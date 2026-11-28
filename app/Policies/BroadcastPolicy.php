<?php

namespace App\Policies;

use App\Models\Broadcast;
use App\Models\User;

class BroadcastPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('broadcasts.send');
    }

    public function view(User $user, Broadcast $broadcast): bool
    {
        return $user->can('broadcasts.send');
    }

    public function create(User $user): bool
    {
        return $user->can('broadcasts.send');
    }

    /**
     * Only drafts can be edited; sent broadcasts are a permanent record.
     */
    public function update(User $user, Broadcast $broadcast): bool
    {
        return $user->can('broadcasts.send') && $broadcast->status === 'draft';
    }

    public function delete(User $user, Broadcast $broadcast): bool
    {
        return $user->can('broadcasts.send') && $broadcast->status === 'draft';
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
