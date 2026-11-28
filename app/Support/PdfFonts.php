<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Open-licence TrueType fonts bundled in public/fonts/pdf, shared by dompdf documents and the
 * in-browser certificate designer so both render with the same typefaces as the website.
 */
final class PdfFonts
{
    public const DIRECTORY = 'fonts/pdf';

    /** The website's typefaces, loaded by every PDF layout. */
    public const THEME = ['Space Grotesk', 'Instrument Sans', 'JetBrains Mono'];

    /**
     * Files per family as [regular, bold, italic, bold italic]. Families without a variant reuse
     * the nearest file, because dompdf would otherwise fall back to a different typeface.
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public const FAMILIES = [
        'Space Grotesk' => ['space-grotesk-500.ttf', 'space-grotesk-700.ttf', 'space-grotesk-500.ttf', 'space-grotesk-700.ttf'],
        'Instrument Sans' => ['instrument-sans-400.ttf', 'instrument-sans-700.ttf', 'instrument-sans-400-italic.ttf', 'instrument-sans-700-italic.ttf'],
        'JetBrains Mono' => ['jetbrains-mono-400.ttf', 'jetbrains-mono-700.ttf', 'jetbrains-mono-400.ttf', 'jetbrains-mono-700.ttf'],
        'Playfair Display' => ['playfair-display-400.ttf', 'playfair-display-700.ttf', 'playfair-display-400-italic.ttf', 'playfair-display-700-italic.ttf'],
        'Cormorant Garamond' => ['cormorant-garamond-500.ttf', 'cormorant-garamond-700.ttf', 'cormorant-garamond-500-italic.ttf', 'cormorant-garamond-700-italic.ttf'],
        'Cinzel' => ['cinzel-400.ttf', 'cinzel-700.ttf', 'cinzel-400.ttf', 'cinzel-700.ttf'],
        'Great Vibes' => ['great-vibes-400.ttf', 'great-vibes-400.ttf', 'great-vibes-400.ttf', 'great-vibes-400.ttf'],
    ];

    private const VARIANTS = [['normal', 'normal'], ['bold', 'normal'], ['normal', 'italic'], ['bold', 'italic']];

    /**
     * `@font-face` rules for dompdf (local file paths). Also makes sure dompdf's font cache exists.
     *
     * @param  iterable<int, string>  $families
     */
    public static function pdfCss(iterable $families = self::THEME): string
    {
        File::ensureDirectoryExists(FormData::textOf(config('dompdf.options.font_dir'), storage_path('fonts')));

        return self::css($families, fn (string $file): string => public_path(self::DIRECTORY.'/'.$file));
    }

    /**
     * `@font-face` rules for the browser (asset URLs).
     *
     * @param  iterable<int, string>  $families
     */
    public static function webCss(iterable $families): string
    {
        return self::css($families, fn (string $file): string => asset(self::DIRECTORY.'/'.$file));
    }

    public static function has(string $family): bool
    {
        return isset(self::FAMILIES[$family]);
    }

    /**
     * @param  iterable<int, string>  $families
     * @param  callable(string): string  $source
     */
    private static function css(iterable $families, callable $source): string
    {
        $css = '';

        foreach (array_unique([...$families]) as $family) {
            foreach (self::FAMILIES[$family] ?? [] as $index => $file) {
                [$weight, $style] = self::VARIANTS[$index];
                $css .= "@font-face { font-family: '{$family}'; font-weight: {$weight}; font-style: {$style}; src: url('{$source($file)}') format('truetype'); }\n";
            }
        }

        return $css;
    }
}
