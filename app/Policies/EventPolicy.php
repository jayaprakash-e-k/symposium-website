<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('events.view');
    }

    public function view(User $user, Event $event): bool
    {
        return $user->can('events.view') && $user->canManageEvent($event);
    }

    public function create(User $user): bool
    {
        return $user->can('events.create');
    }

    public function update(User $user, Event $event): bool
    {
        return $user->can('events.update') && $user->canManageEvent($event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->can('events.delete') && $user->canManageEvent($event) && ! $event->registrations()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('events.delete');
    }

    public function manageResults(User $user, Event $event): bool
    {
        return $user->can('events.declare_results') && $user->canManageEvent($event);
    }
}
