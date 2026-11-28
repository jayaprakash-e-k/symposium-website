<?php

namespace App\Services\Certificates;

use App\Models\CertificateTemplate;
use App\Support\Branding;

/**
 * Turns a template's stored fields into sanitised, positioned text boxes for the PDF and the preview.
 */
class CertificateLayout
{
    public function __construct(private CertificateVariables $variables) {}

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, string>  $values
     * @return list<array{text: string, x: float, y: float, width: float, size: float, font: string, pdf_font: string, css_font: string, bold: bool, italic: bool, color: string, align: string, uppercase: bool}>
     */
    public function boxes(array $fields, array $values, string $orientation = 'landscape'): array
    {
        [$pageWidth, $pageHeight] = CertificateTemplate::pageSizeFor($orientation);
        $boxes = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $text = trim($this->variables->fill((string) ($field['content'] ?? ''), $values));

            if ($text === '') {
                continue;
            }

            $x = $this->clamp($field['x_mm'] ?? 0, 0, $pageWidth);
            $font = (string) ($field['font'] ?? 'sans');

            $boxes[] = [
                'text' => ($field['uppercase'] ?? false) ? mb_strtoupper($text) : $text,
                'x' => $x,
                'y' => $this->clamp($field['y_mm'] ?? 0, 0, $pageHeight),
                'width' => $this->clamp($field['width_mm'] ?? ($pageWidth - $x), 5, $pageWidth - $x),
                'size' => $this->clamp($field['size_pt'] ?? 14, 4, 120),
                'font' => $font,
                'pdf_font' => CertificateFonts::pdf($font),
                'css_font' => CertificateFonts::css($font),
                'bold' => (bool) ($field['bold'] ?? false),
                'italic' => (bool) ($field['italic'] ?? false),
                'color' => Branding::color(is_string($field['color'] ?? null) ? $field['color'] : null, '#111827'),
                'align' => in_array($field['align'] ?? null, ['left', 'center', 'right'], true) ? $field['align'] : 'left',
                'uppercase' => (bool) ($field['uppercase'] ?? false),
            ];
        }

        return $boxes;
    }

    /**
     * @param  array<string, mixed>|null  $qr
     * @return array{x: float, y: float, size: float}|null
     */
    public function qr(?array $qr, string $orientation = 'landscape'): ?array
    {
        if (! ($qr['enabled'] ?? false)) {
            return null;
        }

        [$pageWidth, $pageHeight] = CertificateTemplate::pageSizeFor($orientation);
        $size = $this->clamp($qr['size_mm'] ?? 24, 10, 80);

        return [
            'x' => $this->clamp($qr['x_mm'] ?? 0, 0, $pageWidth - $size),
            'y' => $this->clamp($qr['y_mm'] ?? 0, 0, $pageHeight - $size),
            'size' => $size,
        ];
    }

    private function clamp(mixed $value, float $min, float $max): float
    {
        return round(max($min, min($max, (float) $value)), 2);
    }
}
