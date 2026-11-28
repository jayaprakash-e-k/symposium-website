<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterForEventRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use App\Services\PaymentService;
use App\Support\FormData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $participant = $this->currentParticipant($request);

        return view('participant.registrations.index', [
            'memberships' => $participant->memberships()
                ->with(['registration.event', 'registration.leader.user', 'registration.members'])
                ->get()
                ->sortBy(fn ($m) => $m->registration->event->starts_at),
            'participant' => $participant,
        ]);
    }

    public function store(RegisterForEventRequest $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        abort_unless($event->is_published, 404);

        $registration = $service->register(
            $this->currentParticipant($request),
            $event,
            FormData::from($request->validated())->nullableString('team_name'),
            FormData::from($request->validated())->strings('members'),
        );

        return redirect()->route('registrations.show', $registration)->with('status', __('You are registered for :event.', ['event' => $event->name]));
    }

    public function show(Request $request, EventRegistration $registration, PaymentService $payments): View
    {
        Gate::authorize('view', $registration);

        $registration->load(['event', 'members.participant.user', 'paperSubmission', 'payments' => fn ($q) => $q->latest()]);

        return view('participant.registrations.show', [
            'registration' => $registration,
            'participant' => $this->currentParticipant($request),
            'amountDue' => $payments->outstanding($registration),
            'onlinePayments' => $payments->onlinePaymentsAvailable(),
        ]);
    }

    public function destroy(Request $request, EventRegistration $registration, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('delete', $registration);

        $name = $registration->event->name;
        $service->cancel($registration, $this->currentParticipant($request));

        return redirect()->route('registrations.index')->with('status', __('Your registration for :event was cancelled.', ['event' => $name]));
    }
}
