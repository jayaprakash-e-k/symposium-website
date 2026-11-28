<?php

namespace App\Policies;

use App\Models\EmailTemplate;
use App\Models\User;

class EmailTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('email_templates.view');
    }

    public function view(User $user, EmailTemplate $template): bool
    {
        return $user->can('email_templates.view');
    }

    public function create(User $user): bool
    {
        return $user->can('email_templates.manage');
    }

    public function update(User $user, EmailTemplate $template): bool
    {
        return $user->can('email_templates.manage');
    }

    /**
     * System templates can be reset but never deleted.
     */
    public function delete(User $user, EmailTemplate $template): bool
    {
        return $user->can('email_templates.manage') && ! $template->is_system;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
