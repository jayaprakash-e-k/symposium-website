<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-panel route middleware: staff whose role requires two-factor authentication
 * (Settings → Security, or the REQUIRE_TWO_FACTOR_ROLES override) are sent to the set-up screen
 * until an authenticator app or e-mail codes are on.
 * Everyone else passes; 2FA stays optional for them.
 */
class EnsureTwoFactorForRequiredRoles
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->hasTwoFactorEnabled() || ! $user->mustUseTwoFactor()) {
            return $next($request);
        }

        // The first-run setup wizard comes first (EnsureSetupComplete redirects every other page to it).
        $route = (string) $request->route()?->getName();

        if (str_ends_with($route, '.pages.setup') || str_ends_with($route, '.pages.setup-pending')) {
            return $next($request);
        }

        $url = Filament::getSetUpRequiredMultiFactorAuthenticationUrl() ?? Filament::getUrl() ?? '/admin';

        return $request->expectsJson() ? abort(403, 'Two-factor authentication must be set up first.') : redirect()->guest($url);
    }
}
