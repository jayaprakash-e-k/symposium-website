<?php

namespace App\Http\Responses;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\Honeypot\SpamResponder\SpamResponder;

/**
 * Sends suspected bots (and humans who submitted unusually fast) back to the form with a
 * neutral message, keeping what they typed except passwords. Nothing is processed.
 */
class HoneypotSpamResponder implements SpamResponder
{
    public function respond(Request $request, Closure $next): RedirectResponse
    {
        return back()
            ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
            ->withErrors(['email' => __('We could not process the form. Please wait a moment and try again.')]);
    }
}
