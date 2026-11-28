<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\User;

class EventRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('registrations.view');
    }

    public function view(User $user, EventRegistration $registration): bool
    {
        if ($user->participant !== null && $registration->hasMember($user->participant)) {
            return true;
        }

        return $user->can('registrations.view') && $user->canManageEvent($registration->event_id);
    }

    /**
     * Staff on-spot registration.
     */
    public function create(User $user): bool
    {
        return $user->can('registrations.create');
    }

    /**
     * Participant leader: manage team. Staff: mark attendance.
     */
    public function update(User $user, EventRegistration $registration): bool
    {
        if ($user->participant !== null && $registration->isLedBy($user->participant)) {
            return true;
        }

        return $user->can('registrations.update') && $user->canManageEvent($registration->event_id);
    }

    public function delete(User $user, EventRegistration $registration): bool
    {
        if ($user->participant !== null && $registration->isLedBy($user->participant)) {
            return true;
        }

        return $user->can('registrations.delete') && $user->canManageEvent($registration->event_id);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('registrations.delete');
    }

    public function export(User $user): bool
    {
        return $user->can('registrations.export');
    }
}
