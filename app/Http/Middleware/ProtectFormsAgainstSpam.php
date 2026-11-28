<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Honeypot\Events\SpamDetectedEvent;
use Spatie\Honeypot\Exceptions\SpamException;
use Spatie\Honeypot\SpamProtection;
use Spatie\Honeypot\SpamResponder\SpamResponder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Honeypot check (spatie/laravel-honeypot) for the public forms, including Fortify's routes,
 * which are registered by the package and can't take route middleware individually.
 */
class ProtectFormsAgainstSpam
{
    /**
     * Route names of POST endpoints whose forms render <x-honeypot />.
     *
     * @var list<string>
     */
    public const PROTECTED_ROUTES = ['login.store', 'register.store', 'password.email', 'onspot.store', 'contact.store'];

    /**
     * Routes checked for the honeypot field only: password managers can fill and submit
     * a sign-in form faster than the minimum time.
     *
     * @var list<string>
     */
    public const NO_TIMER_ROUTES = ['login.store'];

    public function __construct(private SpamResponder $responder) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! config('honeypot.enabled') || ! $request->routeIs(...self::PROTECTED_ROUTES)) {
            return $next($request);
        }

        $timer = config('honeypot.valid_from_timestamp');

        try {
            if ($request->routeIs(...self::NO_TIMER_ROUTES)) {
                config(['honeypot.valid_from_timestamp' => false]);
            }

            app(SpamProtection::class)->check($request->all());
        } catch (SpamException) {
            event(new SpamDetectedEvent($request));

            return $this->responder->respond($request, $next);
        } finally {
            config(['honeypot.valid_from_timestamp' => $timer]);
        }

        return $next($request);
    }
}
