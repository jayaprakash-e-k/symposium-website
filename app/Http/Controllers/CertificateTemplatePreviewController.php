<?php

namespace App\Http\Controllers;

use App\Models\CertificateTemplate;
use App\Services\Certificates\CertificateRenderer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The saved template rendered as a real PDF with sample values (opens in a new tab).
 */
class CertificateTemplatePreviewController extends Controller
{
    public function __invoke(CertificateTemplate $template, CertificateRenderer $renderer): Response
    {
        Gate::authorize('update', $template);

        return $renderer->preview($template)->stream(Str::slug($template->name).'-preview.pdf');
    }
}
