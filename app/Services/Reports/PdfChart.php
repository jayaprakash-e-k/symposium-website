<?php

namespace App\Services\Reports;

use App\Support\Money;

/**
 * Chart rendering for dompdf: line charts become a small SVG image (data URI; dompdf renders
 * basic SVG shapes and text), bar charts are drawn with table cells, which dompdf handles natively.
 */
class PdfChart
{
    /**
     * @param  array{title: string, type: string, labels: list<string>, series: list<array{label: string, values: list<int|float>}>, money?: bool}  $chart
     */
    public static function isEmpty(array $chart): bool
    {
        return count($chart['labels']) === 0 || collect($chart['series'])->flatMap(fn ($s) => $s['values'])->sum() == 0;
    }

    /**
     * @param  array{money?: bool}  $chart
     */
    public static function format(array $chart, int|float $value): string
    {
        return ($chart['money'] ?? false)
            ? Money::format((int) round($value * 100))
            : number_format($value, $value == (int) $value ? 0 : 1);
    }

    /**
     * @param  array{series: list<array{values: list<int|float>}>}  $chart
     */
    public static function max(array $chart): float
    {
        return (float) max(1, collect($chart['series'])->flatMap(fn ($s) => $s['values'])->max() ?? 0);
    }

    /**
     * @param  array{title: string, labels: list<string>, series: list<array{label: string, values: list<int|float>}>, money?: bool}  $chart
     * @param  list<string>  $colors
     */
    public static function lineSvgDataUri(array $chart, array $colors, int $width = 720, int $height = 180): string
    {
        $padLeft = 8;
        $padRight = 8;
        $padTop = 16;
        $axis = 22;
        $plotH = $height - $padTop - $axis;
        $max = self::max($chart);
        $n = max(1, count($chart['labels']) - 1);
        $x = fn (int $i): float => round($padLeft + ($width - $padLeft - $padRight) * ($i / $n), 1);
        $y = fn (float $v): float => round($padTop + $plotH * (1 - $v / $max), 1);
        $esc = fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';

        foreach ([0, 0.5, 1] as $g) {
            $gy = $y($max * $g);
            $svg .= '<line x1="0" x2="'.$width.'" y1="'.$gy.'" y2="'.$gy.'" stroke="#e5e7eb" stroke-width="1"/>';
            $svg .= '<text x="'.($width - 2).'" y="'.($gy - 3).'" font-size="9" fill="#9ca3af" text-anchor="end" font-family="DejaVu Sans, sans-serif">'.$esc(self::format($chart, $max * $g)).'</text>';
        }

        foreach ($chart['series'] as $si => $series) {
            $points = collect($series['values'])->map(fn ($v, $i) => $x($i).','.$y((float) $v))->implode(' ');
            $svg .= '<polyline points="'.$points.'" fill="none" stroke="'.$esc($colors[$si % count($colors)]).'" stroke-width="2"/>';
        }

        $step = max(1, (int) ceil(count($chart['labels']) / 8));

        foreach ($chart['labels'] as $i => $label) {
            $last = count($chart['labels']) - 1;

            // Every $step-th label plus the last one, dropping a stepped label that would collide with it.
            if ($i === $last || ($i % $step === 0 && $last - $i >= max(1, intdiv($step * 2, 3)))) {
                $anchor = $i === 0 ? 'start' : ($i === $last ? 'end' : 'middle');
                $svg .= '<text x="'.$x($i).'" y="'.($height - 6).'" font-size="9" fill="#6b7280" text-anchor="'.$anchor.'" font-family="DejaVu Sans, sans-serif">'.$esc((string) $label).'</text>';
            }
        }

        return 'data:image/svg+xml;base64,'.base64_encode($svg.'</svg>');
    }
}
