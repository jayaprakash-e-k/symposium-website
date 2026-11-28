<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Helpers for settings-driven branding assets and colours.
 */
class Branding
{
    /**
     * Public URL for a file stored on the public disk (settings uploads), or null.
     */
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $url = Storage::disk('public')->url($path);
        $appUrl = rtrim(FormData::textOf(config('app.url')), '/');

        // Files on an external disk/CDN keep their own URL.
        if ($appUrl === '' || ! str_starts_with($url, $appUrl)) {
            return $url;
        }

        // Rebuild from the current request so images load on whichever host and sub-path
        // the site is reached through (APP_URL may differ, e.g. /symposium-website behind nginx).
        return asset(ltrim(substr($url, strlen($appUrl)), '/'));
    }

    /**
     * Validated hex colour (prevents CSS injection through settings).
     */
    public static function color(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1 ? $value : $fallback;
    }
}
