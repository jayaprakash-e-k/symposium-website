<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    protected ?string $subheading = 'Roles bundle permissions. Assign them to staff under Users & access → Staff.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New role')->icon(Heroicon::OutlinedPlus)];
    }
}
