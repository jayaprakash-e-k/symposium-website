<?php

namespace App\Filament\Resources\Roles\Concerns;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\FormData;
use App\Support\PermissionRegistry;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Maps the per-group permission checkboxes to and from the role's permissions.
 */
trait SyncsGroupedPermissions
{
    /** @var list<string> */
    protected array $selectedPermissions = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillGroupedPermissions(array $data, Role $role): array
    {
        $granted = array_filter($role->permissions()->pluck('name')->all(), is_string(...));

        foreach (app(PermissionRegistry::class)->grouped() as $key => $group) {
            $data[RoleResource::groupField($key)] = array_values(array_intersect(array_keys($group['permissions']), $granted));
        }

        return $data;
    }

    /**
     * Pull the checkbox values out of the form data (they are not role columns).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractGroupedPermissions(array $data): array
    {
        $registry = app(PermissionRegistry::class);
        $selected = [];

        foreach ($registry->grouped()->keys() as $key) {
            $field = RoleResource::groupField($key);
            array_push($selected, ...FormData::from($data)->strings($field));
            unset($data[$field]);
        }

        // Only permissions that exist in the catalogue can be granted.
        $this->selectedPermissions = array_values(array_intersect(array_unique($selected), array_keys($registry->permissions())));

        return $data;
    }

    protected function syncSelectedPermissions(Role $role): void
    {
        $role->syncPermissions($this->selectedPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
