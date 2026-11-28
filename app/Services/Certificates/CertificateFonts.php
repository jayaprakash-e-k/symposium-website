<?php

namespace App\Services\Certificates;

use App\Support\PdfFonts;

/**
 * Fonts available to certificate fields: the typefaces bundled in public/fonts/pdf plus the ones
 * dompdf ships with. The CSS stack is used for the in-browser designer preview.
 */
final class CertificateFonts
{
    /**
     * @var array<string, array{label: string, pdf: string, css: string}>
     */
    public const FONTS = [
        'grotesk' => ['label' => 'Space Grotesk (website headings)', 'pdf' => 'Space Grotesk', 'css' => "'Space Grotesk', 'Helvetica Neue', Arial, sans-serif"],
        'instrument' => ['label' => 'Instrument Sans (website text)', 'pdf' => 'Instrument Sans', 'css' => "'Instrument Sans', 'Helvetica Neue', Arial, sans-serif"],
        'jetbrains' => ['label' => 'JetBrains Mono (website labels)', 'pdf' => 'JetBrains Mono', 'css' => "'JetBrains Mono', Menlo, Consolas, monospace"],
        'playfair' => ['label' => 'Playfair Display (elegant serif)', 'pdf' => 'Playfair Display', 'css' => "'Playfair Display', Georgia, serif"],
        'cormorant' => ['label' => 'Cormorant Garamond (classic serif)', 'pdf' => 'Cormorant Garamond', 'css' => "'Cormorant Garamond', Georgia, serif"],
        'cinzel' => ['label' => 'Cinzel (engraved capitals)', 'pdf' => 'Cinzel', 'css' => "'Cinzel', Georgia, serif"],
        'script' => ['label' => 'Great Vibes (script, for names)', 'pdf' => 'Great Vibes', 'css' => "'Great Vibes', 'Brush Script MT', cursive"],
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

    /**
     * Bundled font families used by the given boxes (they need an `@font-face` rule in the PDF).
     *
     * @param  iterable<int, array<string, mixed>>  $boxes  laid-out boxes; those with a `pdf_font` are considered
     * @return list<string>
     */
    public static function bundledFamilies(iterable $boxes): array
    {
        return array_values(collect($boxes)->pluck('pdf_font')->unique()->filter(fn (mixed $family): bool => is_string($family) && PdfFonts::has($family))->all());
    }

    /**
     * Every bundled family, for the designer preview (the browser only downloads the ones in use).
     *
     * @return list<string>
     */
    public static function allBundledFamilies(): array
    {
        return array_values(array_filter(array_column(self::FONTS, 'pdf'), PdfFonts::has(...)));
    }
}
