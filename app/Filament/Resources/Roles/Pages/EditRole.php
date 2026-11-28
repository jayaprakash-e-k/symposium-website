<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\Concerns\SyncsGroupedPermissions;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    use SyncsGroupedPermissions;

    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->getRecord();

        return $this->fillGroupedPermissions($data, $role);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Role $record */
        $data = $this->extractGroupedPermissions($data);

        $record->forceFill(array_filter([
            // The key of a system role is referenced in config and code, so it never changes.
            'name' => $record->getAttribute('is_system') ? null : ($data['name'] ?? null),
            'description' => $data['description'] ?? null,
        ], fn ($value, string $key): bool => $key === 'description' || $value !== null, ARRAY_FILTER_USE_BOTH))->save();

        $this->syncSelectedPermissions($record);

        return $record;
    }
}
