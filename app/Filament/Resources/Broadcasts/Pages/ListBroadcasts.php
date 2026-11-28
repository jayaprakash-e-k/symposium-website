<?php

namespace App\Filament\Resources\Broadcasts\Pages;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBroadcasts extends ListRecords
{
    protected static string $resource = BroadcastResource::class;

    protected ?string $subheading = 'Email participants, teams or staff. Each recipient gets a personalised copy.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New announcement')->icon('heroicon-o-plus')];
    }
}
