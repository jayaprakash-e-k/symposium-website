<?php

namespace App\Http\Controllers;

use App\Filament\Pages\CheckIn;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Target of the signed URL in the participant-pass QR. Any phone camera can open it;
 * staff with check-in permission land on the check-in screen with the participant loaded.
 */
class CheckInLinkController extends Controller
{
    public function __invoke(Request $request, Participant $participant): RedirectResponse
    {
        $user = $this->currentUser($request);
        $panel = filament()->getPanel('admin');
        abort_unless($panel !== null && $user->can('checkin.scan') && $user->canAccessPanel($panel), 403);

        return redirect()->to(CheckIn::getUrl(['code' => $participant->code]));
    }
}
