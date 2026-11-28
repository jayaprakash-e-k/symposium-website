<?php

namespace App\Filament\Resources\PaperSubmissions\Pages;

use App\Enums\PaperStatus;
use App\Filament\Resources\PaperSubmissions\PaperSubmissionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPaperSubmission extends ViewRecord
{
    protected static string $resource = PaperSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PaperSubmissionResource::downloadAction(),
            PaperSubmissionResource::reviewAction(PaperStatus::Selected),
            PaperSubmissionResource::reviewAction(PaperStatus::Rejected),
        ];
    }
}
