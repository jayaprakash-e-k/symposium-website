<?php

namespace App\Policies;

use App\Models\Feedback;
use App\Models\User;

class FeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('feedback.view');
    }

    public function view(User $user, Feedback $feedback): bool
    {
        return $user->can('feedback.view') && $user->canManageEvent($feedback->event_id);
    }

    public function create(User $user): bool
    {
        return $user->participant !== null;
    }

    public function update(User $user, Feedback $feedback): bool
    {
        return false;
    }

    public function delete(User $user, Feedback $feedback): bool
    {
        return $user->can('feedback.delete');
    }
}
