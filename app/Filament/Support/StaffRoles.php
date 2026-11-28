<?php

namespace App\Filament\Support;

use App\Exceptions\DomainRuleException;
use App\Models\User;
use App\Support\FormData;
use App\Support\PermissionRegistry;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role assignment rules for staff accounts (anyone who is not a participant).
 */
class StaffRoles
{
    public function __construct(private PermissionRegistry $registry) {}

    /**
     * Roles the actor may hand out to staff: every role except the participant role.
     * Only super admins may grant the super admin role.
     *
     * @return array<string, string> role name => label
     */
    public function options(?User $actor): array
    {
        $superAdmin = $this->registry->superAdminRole();

        return Role::query()
            ->where('guard_name', PermissionRegistry::GUARD)
            ->where('name', '!=', config('permissions.participant_role'))
            ->when(! $actor?->isSuperAdmin(), fn ($q) => $q->where('name', '!=', $superAdmin))
            ->orderBy('name')
            ->get(['name'])
            ->mapWithKeys(fn (Role $role): array => [$role->name => $this->label($role->name)])
            ->all();
    }

    public function label(string $role): string
    {
        return FormData::textOf(config("permissions.roles.{$role}.label"), str($role)->headline()->toString());
    }

    /**
     * Role names from a staff form's raw state.
     *
     * @param  array<string, mixed>|Arrayable<string, mixed>  $state
     * @return list<string>
     */
    public static function fromFormState(array|Arrayable $state): array
    {
        $state = $state instanceof Arrayable ? $state->toArray() : $state;

        return array_values(array_filter((array) ($state['roles'] ?? []), fn (mixed $role): bool => is_string($role) && $role !== ''));
    }

    /**
     * Replace a staff member's roles, enforcing the safety rules.
     *
     * @param  list<string>  $roles
     */
    public function assign(User $target, array $roles, User $actor): void
    {
        $roles = array_values(array_unique(array_filter($roles)));
        $allowed = array_keys($this->options($actor));
        $superAdmin = $this->registry->superAdminRole();
        $targetIsSuperAdmin = $target->isSuperAdmin();

        // Keep a super admin role the actor cannot grant (e.g. admin editing a super admin is blocked by policy anyway).
        if ($targetIsSuperAdmin && ! $actor->isSuperAdmin()) {
            $roles[] = $superAdmin;
        }

        foreach ($roles as $role) {
            $keepsExistingSuperAdmin = $role === $superAdmin && $targetIsSuperAdmin;

            if (! in_array($role, $allowed, true) && ! $keepsExistingSuperAdmin) {
                throw new DomainRuleException("You are not allowed to assign the role [{$role}].");
            }
        }

        if ($targetIsSuperAdmin && ! in_array($superAdmin, $roles, true) && $this->activeSuperAdminCount() <= 1) {
            throw new DomainRuleException('At least one active super admin must remain.');
        }

        try {
            DB::transaction(function () use ($target, $roles, $actor): void {
                $target->syncRoles($roles);
                $this->forgetCache($target);

                if ($target->is($actor) && ! $target->fresh()?->can('panel.access')) {
                    throw new DomainRuleException('You cannot remove your own access to the admin panel.');
                }
            });
        } finally {
            $this->forgetCache($target);
        }
    }

    private function forgetCache(User $user): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->unsetRelation('roles')->unsetRelation('permissions');
    }

    public function activeSuperAdminCount(): int
    {
        return User::role($this->registry->superAdminRole())->where('is_active', true)->count();
    }

    /**
     * Whether deactivating/deleting this user would leave no active super admin.
     */
    public function isLastActiveSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin() && $user->is_active && $this->activeSuperAdminCount() <= 1;
    }
}
