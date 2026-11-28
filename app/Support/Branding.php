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

        // Root-relative, so images load whichever host the site is reached on (APP_URL may differ).
        $url = Storage::disk('public')->url($path);

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    /**
     * Validated hex colour (prevents CSS injection through settings).
     */
    public static function color(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1 ? $value : $fallback;
    }
}
