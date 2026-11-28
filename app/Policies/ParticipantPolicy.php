<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;

class ParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('participants.view');
    }

    public function view(User $user, Participant $participant): bool
    {
        if ($user->participant?->is($participant)) {
            return true;
        }

        return $user->can('participants.view') && $this->inScope($user, $participant);
    }

    public function create(User $user): bool
    {
        return $user->can('participants.create');
    }

    public function update(User $user, Participant $participant): bool
    {
        return $user->can('participants.update') && $this->inScope($user, $participant);
    }

    public function delete(User $user, Participant $participant): bool
    {
        return $user->can('participants.delete') && $user->canManageAllEvents();
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('participants.delete') && $user->canManageAllEvents();
    }

    public function import(User $user): bool
    {
        return $user->can('participants.import');
    }

    public function export(User $user): bool
    {
        return $user->can('participants.export');
    }

    /**
     * Scoped staff may only reach participants registered for one of their events.
     */
    private function inScope(User $user, Participant $participant): bool
    {
        $ids = $user->managedEventIds();

        return $ids === null || $participant->memberships()->whereIn('event_id', $ids)->exists();
    }
}
