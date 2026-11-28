<?php

namespace App\Http\Controllers;

use App\Models\IssuedCertificate;
use App\Services\PdfService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF download for the recipient (participant) or staff who manage the certificate's event.
 */
class CertificateDownloadController extends Controller
{
    public function __invoke(IssuedCertificate $certificate, PdfService $pdf): Response
    {
        Gate::authorize('view', $certificate);

        return $pdf->certificate($certificate)->download($certificate->fileName());
    }
}
