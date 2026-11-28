<?php

namespace App\Filament\Resources\Signatories\Pages;

use App\Filament\Resources\Signatories\SignatoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSignatories extends ManageRecords
{
    protected static string $resource = SignatoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SignatoryResource::usageAction(),
            CreateAction::make()->label('Add signatory'),
        ];
    }
}
