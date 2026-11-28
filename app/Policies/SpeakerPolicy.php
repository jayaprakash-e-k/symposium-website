<?php

namespace App\Policies;

use App\Models\Speaker;
use App\Models\User;

class SpeakerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('speakers.manage');
    }

    public function view(User $user, Speaker $model): bool
    {
        return $user->can('speakers.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('speakers.manage');
    }

    public function update(User $user, Speaker $model): bool
    {
        return $user->can('speakers.manage');
    }

    public function delete(User $user, Speaker $model): bool
    {
        return $user->can('speakers.manage');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('speakers.manage');
    }

    public function reorder(User $user): bool
    {
        return $user->can('speakers.manage');
    }
}
