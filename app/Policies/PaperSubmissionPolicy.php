<?php

namespace App\Policies;

use App\Enums\PaperStatus;
use App\Models\PaperSubmission;
use App\Models\User;

class PaperSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('papers.view');
    }

    public function view(User $user, PaperSubmission $paper): bool
    {
        if ($this->isMember($user, $paper)) {
            return true;
        }

        return $user->can('papers.view') && $user->canManageEvent($paper->event_id);
    }

    public function download(User $user, PaperSubmission $paper): bool
    {
        if ($this->isMember($user, $paper)) {
            return true;
        }

        return $user->can('papers.download') && $user->canManageEvent($paper->event_id);
    }

    /**
     * Download the selection letter: only for selected papers, by a team member or staff who manage the event.
     */
    public function selectionLetter(User $user, PaperSubmission $paper): bool
    {
        if ($paper->status !== PaperStatus::Selected) {
            return false;
        }

        return $this->isMember($user, $paper) || ($user->can('papers.view') && $user->canManageEvent($paper->event_id));
    }

    /**
     * Participant (team leader) edits before review; staff reviews.
     */
    public function update(User $user, PaperSubmission $paper): bool
    {
        if ($user->participant !== null && $paper->registration->isLedBy($user->participant)) {
            return $paper->status === PaperStatus::Pending;
        }

        return $this->review($user, $paper);
    }

    public function review(User $user, PaperSubmission $paper): bool
    {
        return $user->can('papers.review') && $user->canManageEvent($paper->event_id);
    }

    public function delete(User $user, PaperSubmission $paper): bool
    {
        return $user->isSuperAdmin();
    }

    private function isMember(User $user, PaperSubmission $paper): bool
    {
        return $user->participant !== null && $paper->registration->hasMember($user->participant);
    }
}
