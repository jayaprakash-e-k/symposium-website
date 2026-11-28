<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login;

/**
 * Everyone signs in on the site's single /login page; /admin/login only forwards there.
 */
class RedirectToLogin extends Login
{
    public function mount(): void
    {
        $this->redirect(route('login'));
    }
}
