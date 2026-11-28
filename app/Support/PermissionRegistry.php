<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $permissions = [];

        foreach (config()->array('permissions.permissions', []) as $name => $definition) {
            $row = FormData::from($definition);
            $permissions[(string) $name] = ['group' => $row->string('group'), 'label' => $row->string('label'), 'description' => $row->string('description')];
        }

        return $permissions;
    }

    /**
     * @return array<string, array{label: string, icon: string, description: string}>
     */
    public function groups(): array
    {
        $groups = [];

        foreach (config()->array('permissions.groups', []) as $key => $definition) {
            $row = FormData::from($definition);
            $groups[(string) $key] = ['label' => $row->string('label'), 'icon' => $row->string('icon'), 'description' => $row->string('description')];
        }

        return $groups;
    }

    /**
     * @return array<string, array{label: string, description: string, color: string, permissions: string|list<string>}>
     */
    public function roles(): array
    {
        $roles = [];

        foreach (config()->array('permissions.roles', []) as $name => $definition) {
            $row = FormData::from($definition);
            $permissions = $row->get('permissions');
            $roles[(string) $name] = [
                'label' => $row->string('label'),
                'description' => $row->string('description'),
                'color' => $row->string('color', 'gray'),
                'permissions' => is_string($permissions) ? $permissions : $row->strings('permissions'),
            ];
        }

        return $roles;
    }

    public function superAdminRole(): string
    {
        return config()->string('permissions.super_admin_role', 'super-admin');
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
     * @return Collection<string, array{label: string, icon: string, description: string, permissions: non-empty-array<string, array{group: string, label: string, description: string}>}>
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
     * @return array{permissions_created: int, roles_created: int, roles_reset: int, new_defaults_granted: int, permissions_removed: int}
     */
    public function sync(bool $resetRoles = false, bool $prune = false): array
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $stats = ['permissions_created' => 0, 'roles_created' => 0, 'roles_reset' => 0, 'new_defaults_granted' => 0, 'permissions_removed' => 0];

        foreach (array_keys($this->permissions()) as $name) {
            $permission = Permission::findOrCreate($name, self::GUARD);
            $stats['permissions_created'] += (int) $permission->wasRecentlyCreated;
        }

        if ($prune) {
            $removed = Permission::query()
                ->where('guard_name', self::GUARD)
                ->whereNotIn('name', array_keys($this->permissions()))
                ->delete();
            $stats['permissions_removed'] = is_int($removed) ? $removed : 0;
        }

        foreach ($this->roles() as $name => $definition) {
            /** @var Role $role */
            $role = Role::query()->firstOrNew(['name' => $name, 'guard_name' => self::GUARD]);
            $isNew = ! $role->exists;
            $role->forceFill(['description' => $definition['description'], 'is_system' => true])->save();

            $defaults = $this->expand($definition['permissions']);

            if ($isNew || $resetRoles || $name === $this->superAdminRole()) {
                $role->syncPermissions($defaults);
                $stats[$isNew ? 'roles_created' : 'roles_reset'] += (int) ($isNew || $resetRoles);
            } else {
                // Defaults added to the config since this role was last synced (e.g. after an update).
                $new = array_values(array_diff($defaults, $this->offeredDefaults($name)));

                if ($new !== []) {
                    $role->givePermissionTo($new);
                    $stats['new_defaults_granted'] += count($new);
                }
            }

            $this->markOffered($name, $defaults);
        }

        $registrar->forgetCachedPermissions();

        return $stats;
    }

    /**
     * Default permissions this role has already been given once (see role_default_permissions).
     *
     * @return list<string>
     */
    private function offeredDefaults(string $role): array
    {
        if (! Schema::hasTable('role_default_permissions')) {
            return [];
        }

        return array_values(array_filter(DB::table('role_default_permissions')->where('role', $role)->pluck('permission')->all(), is_string(...)));
    }

    /**
     * @param  list<string>  $permissions
     */
    private function markOffered(string $role, array $permissions): void
    {
        if (! Schema::hasTable('role_default_permissions') || $permissions === []) {
            return;
        }

        $now = now();

        foreach (array_chunk($permissions, 200) as $chunk) {
            DB::table('role_default_permissions')->insertOrIgnore(
                array_map(fn (string $permission): array => ['role' => $role, 'permission' => $permission, 'offered_at' => $now], $chunk)
            );
        }
    }
}
