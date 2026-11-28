<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments, RegistrationSettings $registration, ScheduleSettings $schedule): View
    {
        $participant = $this->currentParticipant($request);

        $memberships = $participant->memberships()
            ->with(['registration.event', 'registration.leader.user', 'registration.paperSubmission'])
            ->get()
            ->sortBy(fn ($m) => $m->registration->event->starts_at);

        return view('participant.dashboard', [
            'participant' => $participant,
            'memberships' => $memberships,
            'registrationFeeDue' => $payments->outstanding($participant),
            'onlinePayments' => $payments->onlinePaymentsAvailable(),
            'registration' => $registration,
            'schedule' => $schedule,
        ]);
    }
}
