<?php

namespace App\Support;

use App\Models\User;

/**
 * The signed-in user where one is guaranteed (admin panel pages, actions and widgets sit behind
 * Filament's auth middleware). Aborts with 401 if called without one.
 */
final class CurrentUser
{
    public static function get(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
