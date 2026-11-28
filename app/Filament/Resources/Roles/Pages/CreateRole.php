<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\Concerns\SyncsGroupedPermissions;
use App\Filament\Resources\Roles\RoleResource;
use App\Support\PermissionRegistry;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    use SyncsGroupedPermissions;

    protected static string $resource = RoleResource::class;

    protected static ?string $title = 'New role';

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data = $this->extractGroupedPermissions($data);

        $role = new Role;
        $role->forceFill([
            'name' => $data['name'],
            'guard_name' => PermissionRegistry::GUARD,
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ])->save();

        $this->syncSelectedPermissions($role);

        return $role;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
