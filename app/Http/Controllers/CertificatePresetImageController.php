<?php

namespace App\Http\Controllers;

use App\Models\CertificateTemplate;
use App\Services\Certificates\CertificatePresets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Preview image of a gallery design's background, optionally in the college's brand colours.
 */
class CertificatePresetImageController extends Controller
{
    public function __invoke(Request $request, string $preset, CertificatePresets $presets): Response
    {
        Gate::authorize('viewAny', CertificateTemplate::class);
        abort_unless($presets->has($preset), 404);

        return response($presets->background($preset, $request->boolean('brand'), thumbnail: true), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
