<?php

namespace App\Policies;

use App\Models\Sponsor;
use App\Models\User;

class SponsorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sponsors.manage');
    }

    public function view(User $user, Sponsor $model): bool
    {
        return $user->can('sponsors.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('sponsors.manage');
    }

    public function update(User $user, Sponsor $model): bool
    {
        return $user->can('sponsors.manage');
    }

    public function delete(User $user, Sponsor $model): bool
    {
        return $user->can('sponsors.manage');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('sponsors.manage');
    }

    public function reorder(User $user): bool
    {
        return $user->can('sponsors.manage');
    }
}
