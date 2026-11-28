<?php

namespace App\Services\Certificates;

use App\Enums\CertificateType;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Services\PdfService;
use App\Services\QrCodeService;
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
    ) {}

    public function pdf(IssuedCertificate $certificate): PdfDocument
    {
        $values = [
            ...$certificate->data,
            'certificate.code' => (string) $certificate->code,
            'certificate.verify_url' => $certificate->code ? $certificate->verifyUrl() : '',
        ];

        return $this->render($certificate->template, $certificate->type, $values, 'Certificate '.($certificate->code ?? ''));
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
     */
    public function render(?CertificateTemplate $template, CertificateType $type, array $values, string $title): PdfDocument
    {
        $verifyUrl = $values['certificate.verify_url'] ?? '';

        if ($template === null) {
            return app(PdfService::class)->renderCertificate('pdf.certificate', [
                'type' => $type,
                'values' => $values,
                'qr' => $verifyUrl !== '' ? $this->qr->pngDataUri($verifyUrl, 300) : null,
                'signatories' => collect($this->symposium->certificate_signatories)
                    ->map(fn ($label): string => trim((string) $label))->filter()->take(4)->values()->all(),
            ], 'landscape', $title);
        }

        [$width, $height] = $template->pageSize();
        $qr = $this->layout->qr($template->qr, $template->orientation);
        $boxes = $this->layout->boxes($template->fields ?? [], $values, $template->orientation);

        return app(PdfService::class)->renderCertificate('pdf.certificate-template', [
            'pageWidth' => $width,
            'pageHeight' => $height,
            'background' => $this->backgroundDataUri($template->background),
            'boxes' => $boxes,
            'fontCss' => PdfFonts::pdfCss(CertificateFonts::bundledFamilies($boxes)),
            'qrBox' => $qr,
            'qr' => $qr && $verifyUrl !== '' ? $this->qr->pngDataUri($verifyUrl, 400) : null,
        ], $template->orientation === 'portrait' ? 'portrait' : 'landscape', $title);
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
