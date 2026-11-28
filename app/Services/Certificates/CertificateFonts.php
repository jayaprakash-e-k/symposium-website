<?php

namespace App\Services\Certificates;

/**
 * Fonts available to certificate fields. Only fonts dompdf ships with are offered, so the PDF
 * always matches; the CSS stack is used for the in-browser designer preview.
 */
final class CertificateFonts
{
    /**
     * @var array<string, array{label: string, pdf: string, css: string}>
     */
    public const FONTS = [
        'serif' => ['label' => 'Serif (DejaVu Serif)', 'pdf' => 'DejaVu Serif', 'css' => "'DejaVu Serif', Georgia, 'Times New Roman', serif"],
        'sans' => ['label' => 'Sans (DejaVu Sans)', 'pdf' => 'DejaVu Sans', 'css' => "'DejaVu Sans', Verdana, Arial, sans-serif"],
        'mono' => ['label' => 'Monospace (DejaVu Sans Mono)', 'pdf' => 'DejaVu Sans Mono', 'css' => "'DejaVu Sans Mono', Menlo, Consolas, monospace"],
        'times' => ['label' => 'Times', 'pdf' => 'Times', 'css' => "'Times New Roman', Times, serif"],
        'helvetica' => ['label' => 'Helvetica', 'pdf' => 'Helvetica', 'css' => 'Helvetica, Arial, sans-serif'],
        'courier' => ['label' => 'Courier', 'pdf' => 'Courier', 'css' => "'Courier New', Courier, monospace"],
    ];

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_map(fn (array $font): string => $font['label'], self::FONTS);
    }

    public static function pdf(?string $key): string
    {
        return self::FONTS[$key]['pdf'] ?? self::FONTS['sans']['pdf'];
    }

    public static function css(?string $key): string
    {
        return self::FONTS[$key]['css'] ?? self::FONTS['sans']['css'];
    }
}
