<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('participant.profile', [
            'user' => $this->currentUser($request),
            'participant' => $this->currentParticipant($request),
        ]);
    }
}
