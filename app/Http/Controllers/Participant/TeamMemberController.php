<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamMemberController extends Controller
{
    public function store(Request $request, EventRegistration $registration, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('update', $registration);

        $data = $request->validate(['code' => ['required', 'string', 'max:20', 'alpha_num']]);

        $service->addMember($registration, $this->currentParticipant($request), $data['code']);

        return back()->with('status', __('Teammate added.'));
    }

    public function destroy(Request $request, EventRegistration $registration, RegistrationMember $member, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('update', $registration);

        $service->removeMember($registration, $this->currentParticipant($request), $member);

        return back()->with('status', __('Teammate removed.'));
    }
}
