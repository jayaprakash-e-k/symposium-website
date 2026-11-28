<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\IssuedCertificate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $participant = $this->currentParticipant($request);

        return view('participant.certificates.index', [
            'participant' => $participant,
            'certificates' => IssuedCertificate::query()
                ->where('participant_id', $participant->getKey())
                ->valid()
                ->with('event')
                ->latest('issued_at')
                ->get(),
        ]);
    }
}
