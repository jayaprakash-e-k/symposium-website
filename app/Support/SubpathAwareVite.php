<?php

namespace App\Support;

use Illuminate\Foundation\Vite;

/**
 * Laravel's Vite helper inlines the self-hosted font CSS as built, with root-relative URLs
 * (url("/build/assets/…")). Those break when the site lives in a sub-folder (e.g. /symposium-website
 * behind nginx), so point them at the real asset path instead.
 */
class SubpathAwareVite extends Vite
{
    /**
     * @param  array<string, mixed>  $manifest
     * @param  list<string>|null  $aliases
     */
    protected function renderFontStyle($manifest, $aliases)
    {
        $html = parent::renderFontStyle($manifest, $aliases);
        $root = '/'.trim($this->buildDirectory, '/').'/';
        $real = rtrim($this->assetPath(trim($this->buildDirectory, '/')), '/').'/';

        return $real === $root ? $html : str_replace(['url("'.$root, "url('".$root, 'url('.$root], ['url("'.$real, "url('".$real, 'url('.$real], $html);
    }
}
