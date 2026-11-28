<?php

namespace App\Http\Controllers;

use App\Models\Signatory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves a signature image from the private disk to staff who manage signatures or certificate templates.
 */
class SignatureImageController extends Controller
{
    public function __invoke(Signatory $signatory): Response
    {
        Gate::authorize('viewImage', $signatory);

        $disk = Storage::disk(Signatory::DISK);
        abort_unless($disk->exists($signatory->signature_path), 404);

        return $disk->response($signatory->signature_path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
