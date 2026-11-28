<?php

namespace App\Services\Signatures;

/**
 * Draws a signature-like scribble as a transparent PNG (demo data and tests; no downloads).
 */
class SignatureDrawing
{
    public static function png(string $seed, int $width = 600, int $height = 200, string $hex = '#1e3a8a'): string
    {
        mt_srand(crc32($seed));

        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagesavealpha($image, true);
        imagealphablending($image, false);
        imagefill($image, 0, 0, self::colour($image, 0, 0, 0, 127));
        imagealphablending($image, true);

        $hex = ltrim($hex, '#');
        $ink = self::colour($image, self::channel($hex, 0), self::channel($hex, 2), self::channel($hex, 4), 8);

        // A prolate cycloid gives joined loops like cursive handwriting, with varying letter heights.
        $points = [];
        $loops = 6 + mt_rand(0, 3);
        $baseline = $height * 0.55;
        $span = 2 * M_PI * $loops;
        $advance = ($width - 150) / $span;
        $phase = mt_rand(0, 100) / 100;

        for ($t = 0.0; $t <= $span; $t += 0.08) {
            $amplitude = 30 + 16 * sin($t * 0.45 + $phase * 6) + ($t < 2 * M_PI ? 18 : 0);
            $y = $baseline - $amplitude * cos($t) - 6 * sin($t * 0.3);
            // Lean right like handwriting.
            $points[] = [50 + $advance * $t - $advance * 1.9 * sin($t) + 0.3 * ($baseline - $y), $y];
        }

        $last = end($points);

        for ($i = 0; $i <= 30; $i++) {
            $t = $i / 30;
            $points[] = [$last[0] + $t * 70, $last[1] + $t * 40 - 30 * sin($t * M_PI)];
        }

        self::stroke($image, $points, $ink, 4);

        $underline = [];

        for ($i = 0; $i <= 40; $i++) {
            $t = $i / 40;
            $underline[] = [40 + $t * ($width - 110), $height * 0.82 - 10 * sin($t * M_PI) + 6 * $t];
        }

        self::stroke($image, $underline, $ink, 3);

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    /**
     * One colour channel (0–255) from a six-digit hex colour.
     *
     * @return int<0, 255>
     */
    private static function channel(string $hex, int $offset): int
    {
        return max(0, min(255, intval(substr($hex, $offset, 2), 16)));
    }

    /**
     * @param  int<0, 255>  $red
     * @param  int<0, 255>  $green
     * @param  int<0, 255>  $blue
     * @param  int<0, 127>  $alpha
     */
    private static function colour(\GdImage $image, int $red, int $green, int $blue, int $alpha): int
    {
        $colour = imagecolorallocatealpha($image, $red, $green, $blue, $alpha);

        if ($colour === false) {
            throw new \RuntimeException('Could not allocate a colour for the signature image.');
        }

        return $colour;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points
     */
    private static function stroke(\GdImage $image, array $points, int $color, int $thickness): void
    {
        for ($i = 1; $i < count($points); $i++) {
            [$x1, $y1] = $points[$i - 1];
            [$x2, $y2] = $points[$i];

            // Round brush: overlapping filled circles give smooth joints.
            $steps = max(1, (int) ceil(hypot($x2 - $x1, $y2 - $y1)));

            for ($s = 0; $s <= $steps; $s++) {
                $x = $x1 + ($x2 - $x1) * $s / $steps;
                $y = $y1 + ($y2 - $y1) * $s / $steps;
                imagefilledellipse($image, (int) round($x), (int) round($y), $thickness, $thickness, $color);
            }
        }
    }
}
