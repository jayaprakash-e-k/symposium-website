<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainRuleException;
use App\Models\Event;
use App\Services\EmailVerification;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function verify(Request $request, EmailVerification $verification): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $message = match ($verification->verify($request->user(), (string) $request->input('code'))) {
            'valid' => null,
            'invalid' => __('That code is incorrect. Please try again.'),
            'expired' => __('That code has expired. Request a new one.'),
            'locked' => __('Too many incorrect attempts. Request a new code.'),
        };

        if ($message !== null) {
            return back()->withErrors(['code' => $message]);
        }

        return $this->afterVerification($request);
    }

    /**
     * Finish an on-spot (QR) registration for the event the walk-in scanned, if any.
     */
    private function afterVerification(Request $request): RedirectResponse
    {
        $eventId = $request->session()->pull('onspot.event_id');
        $event = $eventId ? Event::query()->published()->whereKey($eventId)->first() : null;

        if ($event !== null && $request->user()->participant !== null) {
            try {
                $registration = app(EventRegistrationService::class)->register($request->user()->participant, $event, onspot: true);

                return redirect()->route('registrations.show', $registration)
                    ->with('status', __('You are registered for :event. Show your participant ID at the desk.', ['event' => $event->name]));
            } catch (DomainRuleException $e) {
                return redirect()->route('events.show', $event)->with('error', $e->getMessage());
            }
        }

        return redirect()->intended(route('dashboard'))->with('status', __('Your email address has been verified.'));
    }

    public function resend(Request $request, EmailVerification $verification): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $verification->send($request->user());
        }

        return back()->with('status', __('A new verification code has been sent to your email.'));
    }
}
