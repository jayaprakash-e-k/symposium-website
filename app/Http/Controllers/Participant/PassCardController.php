<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The participant's pass as a phone-friendly page (big check-in QR). The service worker keeps a copy
 * so it opens without a network connection at the venue.
 */
class PassCardController extends Controller
{
    public function __invoke(Request $request, PdfService $pdf, QrCodeService $qr): Response
    {
        $participant = $this->currentParticipant($request);
        $participant->loadMissing('user', 'events');

        return response()->view('participant.pass-card', [
            'participant' => $participant,
            'events' => $participant->events->sortBy('starts_at')->values(),
            'qr' => $qr->svg($pdf->checkInUrl($participant), 560, '#111113'),
            'generatedAt' => now(),
        ])->header('Cache-Control', 'private, no-cache');
    }
}
