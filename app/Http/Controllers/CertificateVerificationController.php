<?php

namespace App\Http\Controllers;

use App\Models\IssuedCertificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public check that a certificate is genuine (the QR code on each certificate opens this page).
 * Shows only the recipient's name, the event and the type — never contact details.
 */
class CertificateVerificationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $code = $this->normalise((string) $request->query('code', ''));

        if ($code !== '') {
            return redirect()->route('certificates.verify', $code);
        }

        return view('certificates.verify', ['code' => null, 'certificate' => null]);
    }

    public function show(string $code): View
    {
        $code = $this->normalise($code);

        $certificate = $code === '' ? null : IssuedCertificate::query()->where('code', $code)->first();

        return view('certificates.verify', ['code' => $code, 'certificate' => $certificate]);
    }

    /**
     * Accept codes typed without dashes or in lower case.
     */
    private function normalise(string $code): string
    {
        $raw = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));

        return strlen($raw) === 16 ? implode('-', str_split($raw, 4)) : '';
    }
}
