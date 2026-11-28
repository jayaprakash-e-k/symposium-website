<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts the participant area to active users with a participant profile.
 */
class EnsureParticipant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('This account has been disabled.')]);
        }

        if ($user->participant === null) {
            return $user->canAccessPanel(filament()->getDefaultPanel())
                ? redirect('/admin')
                : abort(403);
        }

        return $next($request);
    }
}
