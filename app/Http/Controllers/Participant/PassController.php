<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PassController extends Controller
{
    public function __invoke(Request $request, PdfService $pdf): Response
    {
        $participant = $this->currentParticipant($request);

        return $pdf->participantPass($participant)->download('participant-pass-'.$participant->code.'.pdf');
    }
}
