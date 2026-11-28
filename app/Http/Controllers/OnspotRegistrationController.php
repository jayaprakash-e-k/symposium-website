<?php

namespace App\Http\Controllers;

use App\Actions\RegisterParticipant;
use App\Enums\ParticipantSource;
use App\Http\Requests\OnspotRegistrationRequest;
use App\Models\Event;
use App\Services\EmailVerification;
use App\Settings\RegistrationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Walk-in registration opened from the venue / event QR codes.
 * Works even when online registration has closed; fees are collected at the desk.
 */
class OnspotRegistrationController extends Controller
{
    public function create(Request $request, RegistrationSettings $settings): View|RedirectResponse
    {
        if ($request->user()?->participant !== null) {
            $event = $this->event($request->query('event'));

            return $event ? redirect()->route('events.show', $event) : redirect()->route('dashboard');
        }

        return view('onspot.create', [
            'enabled' => $settings->onspot_self_registration,
            'event' => $this->event($request->query('event')),
        ]);
    }

    public function store(OnspotRegistrationRequest $request, RegistrationSettings $settings, RegisterParticipant $register, EmailVerification $verification): RedirectResponse
    {
        abort_unless($settings->onspot_self_registration, 403);

        $participant = $register->handle(RegisterParticipant::input($request->safe()->except(['event', 'password_confirmation'])), ParticipantSource::Onspot);

        Auth::login($participant->user);
        $request->session()->regenerate();

        if ($event = $this->event($request->input('event'))) {
            // Completed after e-mail verification (see VerifyEmailController).
            $request->session()->put('onspot.event_id', $event->getKey());
        }

        $verification->send($participant->user);

        return redirect()->route('verification.notice')->with('status', __('Welcome! Your participant ID is :code. Enter the code we emailed you to continue.', ['code' => $participant->code]));
    }

    private function event(mixed $slug): ?Event
    {
        return is_string($slug) && $slug !== ''
            ? Event::query()->published()->where('slug', $slug)->first()
            : null;
    }
}
