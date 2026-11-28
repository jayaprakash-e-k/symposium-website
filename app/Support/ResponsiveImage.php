<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Resized WebP copies of uploaded images (public disk), created on first use with GD so pages don't
 * ship 2000-pixel photos into 400-pixel slots. Anything that can't be resized falls back to the original.
 */
class ResponsiveImage
{
    public const DIRECTORY = '_variants';

    private const RESIZABLE = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * `srcset` value for the given widths (only those smaller than the original), or null when the
     * image can't be resized. The original is always the largest candidate.
     *
     * @param  list<int>  $widths
     */
    public static function srcset(?string $path, array $widths): ?string
    {
        $size = self::size($path);

        if ($path === null || $size === null) {
            return null;
        }

        $candidates = [];

        foreach ($widths as $width) {
            if ($width < $size[0] && ($url = self::url($path, $width)) !== null) {
                $candidates[] = $url.' '.$width.'w';
            }
        }

        if ($candidates === []) {
            return null;
        }

        $candidates[] = Branding::url($path).' '.$size[0].'w';

        return implode(', ', $candidates);
    }

    /**
     * URL of a copy at most $width pixels wide (the original when it is already that small or can't be resized).
     */
    public static function url(?string $path, int $width): ?string
    {
        $size = self::size($path);

        if ($path === null || $size === null || $width >= $size[0]) {
            return Branding::url($path);
        }

        $disk = Storage::disk('public');
        $variant = self::variantPath($path, $width);

        if (! $disk->exists($variant)) {
            try {
                $image = self::resize($disk->path($path), $width);
            } catch (Throwable $e) {
                report($e);

                return Branding::url($path);
            }

            if ($image === null) {
                return Branding::url($path);
            }

            $disk->put($variant, $image);
        }

        return Branding::url($variant);
    }

    /**
     * Variant file name: tied to the source's path and modification time, so a replaced file gets new copies.
     */
    public static function variantPath(string $path, int $width): string
    {
        $disk = Storage::disk('public');
        $version = substr(hash('sha256', $path.'|'.$disk->lastModified($path)), 0, 12);

        return self::DIRECTORY.'/'.$width.'/'.pathinfo($path, PATHINFO_FILENAME).'-'.$version.'.webp';
    }

    /**
     * Width and height of a resizable image on the public disk, or null.
     *
     * @return array{0: int, 1: int}|null
     */
    private static function size(?string $path): ?array
    {
        if (blank($path) || ! function_exists('imagewebp')) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $info = @getimagesize($disk->path($path));

        if ($info === false || ! in_array($info['mime'], self::RESIZABLE, true)) {
            return null;
        }

        return [$info[0], $info[1]];
    }

    private static function resize(string $file, int $width): ?string
    {
        $contents = file_get_contents($file);
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $resized = imagescale($source, $width, -1, IMG_BICUBIC);
        imagedestroy($source);

        if ($resized === false) {
            return null;
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        ob_start();
        imagewebp($resized, null, 80);
        $webp = (string) ob_get_clean();
        imagedestroy($resized);

        return $webp === '' ? null : $webp;
    }
}
