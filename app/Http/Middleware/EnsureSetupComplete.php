<?php

namespace App\Http\Middleware;

use App\Filament\Pages\Setup;
use App\Filament\Pages\SetupPending;
use App\Settings\SetupSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Until the first-time setup wizard is finished, admin-panel pages redirect to it
 * (or to a "setup in progress" page for staff who cannot run it).
 */
class EnsureSetupComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->setupIsComplete() || $request->user() === null) {
            return $next($request);
        }

        $route = (string) $request->route()?->getName();

        if (str_ends_with($route, '.pages.setup') || str_ends_with($route, '.pages.setup-pending') || str_ends_with($route, '.auth.logout')) {
            return $next($request);
        }

        $target = $request->user()->can('settings.setup') ? Setup::getUrl() : SetupPending::getUrl();

        return $request->expectsJson() ? abort(409, 'Setup is not complete.') : redirect()->to($target);
    }

    private function setupIsComplete(): bool
    {
        try {
            return app(SetupSettings::class)->isComplete();
        } catch (Throwable) {
            // Settings tables not migrated yet: don't block the panel.
            return true;
        }
    }
}
