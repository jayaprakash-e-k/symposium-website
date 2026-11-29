<?php

namespace App\Http\Controllers;

use App\Services\Pwa\PwaIcons;
use App\Settings\BrandingSettings;
use App\Settings\SymposiumSettings;
use App\Support\Branding;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Web app manifest for the installable participant app (start page: the participant dashboard).
 */
class ManifestController extends Controller
{
    public function __invoke(SymposiumSettings $symposium, BrandingSettings $branding, PwaIcons $icons): JsonResponse
    {
        $name = $symposium->fullName() ?: config('app.name');
        $scope = rtrim(url('/'), '/').'/';

        return response()->json([
            'id' => $scope,
            'name' => $name,
            'short_name' => Str::limit($symposium->name, 12, ''),
            'description' => $symposium->tagline ?: $branding->college_name,
            'lang' => str_replace('_', '-', app()->getLocale()),
            'start_url' => route('dashboard', ['source' => 'pwa']),
            'scope' => $scope,
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => Branding::color($branding->primary_color, '#4f46e5'),
            'background_color' => '#f4f2ec',
            'icons' => $icons->manifestIcons(),
            'shortcuts' => [
                ['name' => __('My pass'), 'url' => route('pass.card'), 'icons' => [['src' => $icons->url('icon-192'), 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => __('My events'), 'url' => route('registrations.index')],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
