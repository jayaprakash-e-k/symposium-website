<?php

namespace App\Filament\Http;

use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;

/**
 * Guests hitting the admin panel go straight to the shared /login page.
 */
class Authenticate extends FilamentAuthenticate
{
    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}
