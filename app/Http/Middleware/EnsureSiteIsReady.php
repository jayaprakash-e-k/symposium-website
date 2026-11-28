<?php

namespace App\Http\Middleware;

use App\Settings\SetupSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Shows a "coming soon" page on the public site until the setup wizard has been completed.
 */
class EnsureSiteIsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $ready = app(SetupSettings::class)->isComplete();
        } catch (Throwable) {
            $ready = false;
        }

        if (! $ready) {
            return response()->view('coming-soon', status: 503)->header('Retry-After', '3600');
        }

        return $next($request);
    }
}
