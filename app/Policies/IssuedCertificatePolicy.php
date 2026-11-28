<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\IssuedCertificate;
use App\Models\User;

class IssuedCertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('certificates.view');
    }

    /**
     * Participants may open their own certificates; staff those of events they manage.
     */
    public function view(User $user, IssuedCertificate $certificate): bool
    {
        if ($user->participant !== null && $certificate->participant_id === $user->participant->getKey()) {
            return ! $certificate->isRevoked();
        }

        return $user->can('certificates.view') && $this->inScope($user, $certificate->event_id);
    }

    public function create(User $user): bool
    {
        return $user->can('certificates.issue');
    }

    /**
     * Revoke, re-issue and e-mail.
     */
    public function update(User $user, IssuedCertificate $certificate): bool
    {
        return $user->can('certificates.issue') && $this->inScope($user, $certificate->event_id);
    }

    /**
     * Generate certificates in bulk for an event.
     */
    public function issueForEvent(User $user, Event $event): bool
    {
        return $user->can('certificates.issue') && $user->canManageEvent($event);
    }

    /**
     * Certificates without an event (custom/merit) are managed only by staff who manage all events.
     */
    private function inScope(User $user, ?int $eventId): bool
    {
        return $eventId === null ? $user->canManageAllEvents() : $user->canManageEvent($eventId);
    }
}
