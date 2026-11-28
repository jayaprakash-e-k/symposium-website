<?php

namespace App\Services\Certificates;

use App\Models\CertificateTemplate;
use App\Support\Branding;
use App\Support\FormData;

/**
 * Turns a template's stored fields into sanitised, positioned text boxes for the PDF and the preview.
 */
class CertificateLayout
{
    public function __construct(private CertificateVariables $variables) {}

    /**
     * @param  array<int|string, mixed>  $fields  stored or live form state; anything that isn't a field array is skipped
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

            $text = trim($this->variables->fill(FormData::from($field)->string('content'), $values));

            if ($text === '') {
                continue;
            }

            $x = $this->clamp($field['x_mm'] ?? 0, 0, $pageWidth);
            $font = FormData::from($field)->string('font', 'sans');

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
     * Signature slots placed in the designer, clamped to the page. `index` is the slot's position in
     * the template (issued certificates record one signatory per slot).
     *
     * @param  array<int, mixed>  $slots
     * @return list<array{index: int, x: float, y: float, width: float, height: float, align: string, show_name: bool, show_designation: bool, show_line: bool, size: float, color: string, font: string, pdf_font: string, css_font: string}>
     */
    public function signatures(array $slots, string $orientation = 'landscape'): array
    {
        [$pageWidth, $pageHeight] = CertificateTemplate::pageSizeFor($orientation);
        $result = [];

        foreach (array_values($slots) as $index => $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $x = $this->clamp($slot['x_mm'] ?? 0, 0, $pageWidth - 10);
            $font = FormData::from($slot)->string('font', 'instrument');

            $result[] = [
                'index' => $index,
                'x' => $x,
                'y' => $this->clamp($slot['y_mm'] ?? 0, 0, $pageHeight - 10),
                'width' => $this->clamp($slot['width_mm'] ?? 60, 10, $pageWidth - $x),
                'height' => $this->clamp($slot['height_mm'] ?? 16, 6, 40),
                'align' => in_array($slot['align'] ?? null, ['left', 'center', 'right'], true) ? $slot['align'] : 'center',
                'show_name' => (bool) ($slot['show_name'] ?? true),
                'show_designation' => (bool) ($slot['show_designation'] ?? true),
                'show_line' => (bool) ($slot['show_line'] ?? true),
                'size' => $this->clamp($slot['size_pt'] ?? 9, 5, 24),
                'color' => Branding::color(is_string($slot['color'] ?? null) ? $slot['color'] : null, '#111827'),
                'font' => $font,
                'pdf_font' => CertificateFonts::pdf($font),
                'css_font' => CertificateFonts::css($font),
            ];
        }

        return $result;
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
        return round(max($min, min($max, FormData::numberOf($value))), 2);
    }
}
