<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reads config/permissions.php and keeps the database in sync with it.
 */
class PermissionRegistry
{
    public const GUARD = 'web';

    /**
     * @return array<string, array{group: string, label: string, description: string}>
     */
    public function permissions(): array
    {
        return config('permissions.permissions', []);
    }

    /**
     * @return array<string, array{label: string, icon: string, description: string}>
     */
    public function groups(): array
    {
        return config('permissions.groups', []);
    }

    /**
     * @return array<string, array{label: string, description: string, color: string, permissions: string|list<string>}>
     */
    public function roles(): array
    {
        return config('permissions.roles', []);
    }

    public function superAdminRole(): string
    {
        return (string) config('permissions.super_admin_role', 'super-admin');
    }

    public function isSystemRole(string $name): bool
    {
        return array_key_exists($name, $this->roles());
    }

    public function label(string $permission): string
    {
        return $this->permissions()[$permission]['label'] ?? Str::headline($permission);
    }

    public function description(string $permission): ?string
    {
        return $this->permissions()[$permission]['description'] ?? null;
    }

    /**
     * Permissions grouped for the UI: group key => [meta, permissions => [name => meta]].
     *
     * @return Collection<string, array{label: string, icon: string, description: string, permissions: array<string, array{group: string, label: string, description: string}>}>
     */
    public function grouped(): Collection
    {
        $permissions = collect($this->permissions());

        return collect($this->groups())
            ->map(fn (array $group, string $key) => [
                ...$group,
                'permissions' => $permissions->filter(fn (array $p) => $p['group'] === $key)->all(),
            ])
            ->filter(fn (array $group) => $group['permissions'] !== []);
    }

    /**
     * Expand a role definition ('*', 'events.*', exact names) into permission names.
     *
     * @param  string|list<string>  $definition
     * @return list<string>
     */
    public function expand(string|array $definition): array
    {
        $all = array_keys($this->permissions());

        if ($definition === '*') {
            return $all;
        }

        $expanded = [];

        foreach ((array) $definition as $pattern) {
            $matches = array_values(array_filter($all, fn (string $name) => Str::is($pattern, $name)));

            if ($matches === []) {
                throw new InvalidArgumentException("Role permission [{$pattern}] does not match any permission in config/permissions.php.");
            }

            array_push($expanded, ...$matches);
        }

        return array_values(array_unique($expanded));
    }

    /**
     * Create missing permissions and roles. Existing role permissions are only
     * reset when requested, so admin changes in the UI survive deploys.
     *
     * @return array{permissions_created: int, roles_created: int, roles_reset: int, permissions_removed: int}
     */
    public function sync(bool $resetRoles = false, bool $prune = false): array
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $stats = ['permissions_created' => 0, 'roles_created' => 0, 'roles_reset' => 0, 'permissions_removed' => 0];

        foreach (array_keys($this->permissions()) as $name) {
            $permission = Permission::findOrCreate($name, self::GUARD);
            $stats['permissions_created'] += (int) $permission->wasRecentlyCreated;
        }

        if ($prune) {
            $stats['permissions_removed'] = Permission::query()
                ->where('guard_name', self::GUARD)
                ->whereNotIn('name', array_keys($this->permissions()))
                ->delete();
        }

        foreach ($this->roles() as $name => $definition) {
            /** @var Role $role */
            $role = Role::query()->firstOrNew(['name' => $name, 'guard_name' => self::GUARD]);
            $isNew = ! $role->exists;
            $role->forceFill(['description' => $definition['description'], 'is_system' => true])->save();

            if ($isNew || $resetRoles || $name === $this->superAdminRole()) {
                $role->syncPermissions($this->expand($definition['permissions']));
                $stats[$isNew ? 'roles_created' : 'roles_reset'] += (int) ($isNew || $resetRoles);
            }
        }

        $registrar->forgetCachedPermissions();

        return $stats;
    }
}
