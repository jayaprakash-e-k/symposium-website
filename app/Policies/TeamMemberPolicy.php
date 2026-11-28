<?php

namespace App\Policies;

use App\Models\TeamMember;
use App\Models\User;

class TeamMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('team.manage');
    }

    public function view(User $user, TeamMember $member): bool
    {
        return $user->can('team.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('team.manage');
    }

    public function update(User $user, TeamMember $member): bool
    {
        return $user->can('team.manage');
    }

    public function delete(User $user, TeamMember $member): bool
    {
        return $user->can('team.manage');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('team.manage');
    }

    public function reorder(User $user): bool
    {
        return $user->can('team.manage');
    }
}
