<?php

use App\Exceptions\DomainRuleException;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureParticipant;
use App\Http\Middleware\EnsureSiteIsReady;
use App\Http\Middleware\ProtectFormsAgainstSpam;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        // Honeypot for the public forms (sign-in, sign-up, password reset, on-spot, contact).
        $middleware->web(append: [ProtectFormsAgainstSpam::class]);

        $middleware->alias([
            'verified.otp' => EnsureEmailIsVerified::class,
            'participant' => EnsureParticipant::class,
            'site.ready' => EnsureSiteIsReady::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/razorpay',
        ]);

        $middleware->redirectUsersTo(fn (Request $request): string => $request->user()?->participant === null ? '/admin' : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Business-rule violations carry user-safe messages.
        $exceptions->render(function (DomainRuleException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['general' => $e->getMessage()]);
        });

        $exceptions->dontReport(DomainRuleException::class);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
