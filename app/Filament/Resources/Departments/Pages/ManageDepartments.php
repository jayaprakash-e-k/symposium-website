<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDepartments extends ManageRecords
{
    protected static string $resource = DepartmentResource::class;

    protected ?string $subheading = 'Departments taking part in the symposium. Each gets its own page on the website.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New department')];
    }
}
