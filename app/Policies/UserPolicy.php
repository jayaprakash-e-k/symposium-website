<?php

namespace App\Policies;

use App\Models\User;

/**
 * Staff accounts (users with admin panel access).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    /**
     * Only super admins may edit other super admins.
     */
    public function update(User $user, User $model): bool
    {
        return $user->can('users.manage') && (! $model->isSuperAdmin() || $user->isSuperAdmin());
    }

    public function delete(User $user, User $model): bool
    {
        return $user->can('users.manage') && ! $model->is($user) && (! $model->isSuperAdmin() || $user->isSuperAdmin());
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
