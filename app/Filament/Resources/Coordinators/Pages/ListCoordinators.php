<?php

namespace App\Filament\Resources\Coordinators\Pages;

use App\Filament\Resources\Coordinators\CoordinatorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCoordinators extends ListRecords
{
    protected static string $resource = CoordinatorResource::class;

    protected ?string $subheading = 'Faculty and student coordinators who manage events.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Invite coordinator')->icon(Heroicon::OutlinedUserPlus)];
    }
}
