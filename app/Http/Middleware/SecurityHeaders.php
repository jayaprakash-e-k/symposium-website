<?php

namespace App\Http\Middleware;

use App\Support\FormData;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=(self "https://checkout.razorpay.com" "https://api.razorpay.com")');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        // Filament/Livewire/Alpine require 'unsafe-eval' and inline styles; Vite's dev server is allowed only locally.
        $dev = app()->isLocal() ? ' http://localhost:5173 ws://localhost:5173 http://127.0.0.1:5173 ws://127.0.0.1:5173' : '';

        // The app's own canonical origin (APP_URL), e.g. Filament upload previews use absolute storage URLs.
        $appOrigin = ($parts = parse_url(FormData::textOf(config('app.url')))) && isset($parts['scheme'], $parts['host'])
            ? ' '.$parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
            : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://checkout.razorpay.com".$dev,
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net".$dev,
            "font-src 'self' data: https://fonts.bunny.net".$dev,
            "img-src 'self' data: blob: https:".$appOrigin.$dev,
            "media-src 'self' blob:".$appOrigin,
            "worker-src 'self' blob:",
            "manifest-src 'self'",
            "connect-src 'self' https://api.razorpay.com https://lumberjack.razorpay.com".$dev,
            'frame-src https://api.razorpay.com https://checkout.razorpay.com https://www.google.com https://maps.google.com',
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }
}
