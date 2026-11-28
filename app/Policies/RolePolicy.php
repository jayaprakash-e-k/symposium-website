<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PermissionRegistry;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function __construct(private PermissionRegistry $registry) {}

    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.manage');
    }

    /**
     * The super admin role always holds every permission and is never edited.
     */
    public function update(User $user, Role $role): bool
    {
        return $user->can('roles.manage') && $role->name !== $this->registry->superAdminRole();
    }

    /**
     * System roles (from config) can't be deleted, nor can roles still assigned to users.
     */
    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.manage')
            && ! $role->getAttribute('is_system')
            && ! $this->registry->isSystemRole($role->name)
            && ! $role->users()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
