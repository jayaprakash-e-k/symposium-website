<?php

namespace App\Policies;

use App\Models\Coordinator;
use App\Models\User;

class CoordinatorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('coordinators.view');
    }

    public function view(User $user, Coordinator $coordinator): bool
    {
        return $user->can('coordinators.view');
    }

    public function create(User $user): bool
    {
        return $user->can('coordinators.create');
    }

    public function update(User $user, Coordinator $coordinator): bool
    {
        return $user->can('coordinators.update');
    }

    public function delete(User $user, Coordinator $coordinator): bool
    {
        return $user->can('coordinators.delete') && ! $coordinator->user->is($user);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('coordinators.delete');
    }
}
