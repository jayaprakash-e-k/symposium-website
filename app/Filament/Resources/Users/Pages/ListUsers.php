<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected ?string $subheading = 'People who can sign in to the admin panel. Participants are managed under People.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add staff member')->icon(Heroicon::OutlinedUserPlus)];
    }
}
