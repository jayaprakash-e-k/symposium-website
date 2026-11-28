<?php

namespace App\Services\Certificates;

use App\Enums\CertificateType;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\Signatures\SignatureImages;
use App\Settings\SignatureSettings;
use App\Settings\SymposiumSettings;
use App\Support\PdfFonts;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Support\Facades\Storage;

/**
 * Renders certificates: designed templates (background + placed fields) or the built-in Classic layout.
 */
class CertificateRenderer
{
    /** Background images larger than this are not embedded (keeps dompdf memory in check). */
    public const MAX_BACKGROUND_BYTES = 8 * 1024 * 1024;

    public function __construct(
        private CertificateLayout $layout,
        private CertificateVariables $variables,
        private QrCodeService $qr,
        private SymposiumSettings $symposium,
        private SignatureImages $signatures,
    ) {}

    public function pdf(IssuedCertificate $certificate): PdfDocument
    {
        $values = [
            ...$certificate->data,
            'certificate.code' => (string) $certificate->code,
            'certificate.verify_url' => $certificate->code ? $certificate->verifyUrl() : '',
        ];

        return $this->render($certificate->template, $certificate->type, $values, 'Certificate '.($certificate->code ?? ''), $certificate->signatory_ids);
    }

    /**
     * The template filled with sample values (designer "Preview PDF").
     */
    public function preview(CertificateTemplate $template): PdfDocument
    {
        return $this->render($template, $template->type, $this->variables->samples(), 'Preview — '.$template->name);
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<int, int|null>|null  $signatoryIds  Signatories recorded when the certificate was issued
     *                                                   (one per signature slot); null = the current choice.
     */
    public function render(?CertificateTemplate $template, CertificateType $type, array $values, string $title, ?array $signatoryIds = null): PdfDocument
    {
        $verifyUrl = $values['certificate.verify_url'] ?? '';

        if ($template === null) {
            return app(PdfService::class)->renderCertificate('pdf.certificate', [
                'type' => $type,
                'values' => $values,
                'qr' => $verifyUrl !== '' ? $this->qr->pngDataUri($verifyUrl, 300) : null,
                'signatories' => $this->classicSignatories($signatoryIds),
            ], 'landscape', $title);
        }

        [$width, $height] = $template->pageSize();
        $qr = $this->layout->qr($template->qr, $template->orientation);
        $boxes = $this->layout->boxes($template->fields ?? [], $values, $template->orientation);
        $signatures = $this->templateSignatures($template, $signatoryIds);

        return app(PdfService::class)->renderCertificate('pdf.certificate-template', [
            'pageWidth' => $width,
            'pageHeight' => $height,
            'background' => $this->backgroundDataUri($template->background),
            'boxes' => $boxes,
            'signatures' => $signatures,
            'fontCss' => PdfFonts::pdfCss(CertificateFonts::bundledFamilies([...$boxes, ...$signatures])),
            'qrBox' => $qr,
            'qr' => $qr && $verifyUrl !== '' ? $this->qr->pngDataUri($verifyUrl, 400) : null,
        ], $template->orientation === 'portrait' ? 'portrait' : 'landscape', $title);
    }

    /**
     * The signatory ids a certificate would use right now: one per signature slot of the template,
     * or the Classic certificate's signatories from Settings → Signatures.
     *
     * @return list<int|null>
     */
    public function currentSignatoryIds(?CertificateTemplate $template): array
    {
        if ($template === null) {
            return $this->signatures->configuredIds('certificate');
        }

        return collect($template->signatures ?? [])
            ->map(fn ($slot): ?int => is_array($slot) && is_numeric($slot['signatory_id'] ?? null) ? (int) $slot['signatory_id'] : null)
            ->values()
            ->all();
    }

    /**
     * Signature blocks for the Classic certificate; the plain labels from Settings → Symposium when
     * no signatories are chosen.
     *
     * @param  array<int, int|null>|null  $signatoryIds
     * @return list<array<string, mixed>>
     */
    private function classicSignatories(?array $signatoryIds): array
    {
        $signatories = $this->signatures->forIds($signatoryIds ?? $this->signatures->configuredIds('certificate'));

        if ($signatories !== []) {
            return array_slice($signatories, 0, SignatureSettings::MAX_CERTIFICATE);
        }

        return collect($this->symposium->certificate_signatories)
            ->map(fn ($label): string => trim((string) $label))->filter()->take(SignatureSettings::MAX_CERTIFICATE)
            ->map(fn (string $label): array => ['label' => $label])->values()->all();
    }

    /**
     * Positioned signature slots of a designed template, each with its signatory's image and text.
     *
     * @param  array<int, int|null>|null  $signatoryIds
     * @return list<array<string, mixed>>
     */
    public function templateSignatures(CertificateTemplate $template, ?array $signatoryIds = null): array
    {
        $slots = $this->layout->signatures($template->signatures ?? [], $template->orientation);
        $current = $this->currentSignatoryIds($template);
        $ids = collect($slots)->map(fn (array $slot): ?int => $signatoryIds !== null && array_key_exists($slot['index'], $signatoryIds)
            ? (is_numeric($signatoryIds[$slot['index']]) ? (int) $signatoryIds[$slot['index']] : null)
            : ($current[$slot['index']] ?? null));
        $people = collect($this->signatures->forIds($ids->filter()->unique()->values()))->keyBy('id');

        return collect($slots)
            ->map(function (array $slot, int $i) use ($ids, $people): ?array {
                $person = $people->get($ids[$i]);

                return $person === null ? null : [...$slot, 'image' => $person['image'], 'name' => $person['name'], 'designation' => $person['designation']];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Inline the background (remote fetching stays disabled in dompdf).
     */
    public function backgroundDataUri(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path) || $disk->size($path) > self::MAX_BACKGROUND_BYTES) {
            return null;
        }

        $mime = (string) $disk->mimeType($path);

        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) $disk->get($path));
    }
}
