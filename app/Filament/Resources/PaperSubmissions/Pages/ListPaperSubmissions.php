<?php

namespace App\Filament\Resources\PaperSubmissions\Pages;

use App\Exports\ExportFormat;
use App\Exports\PaperAbstractsExport;
use App\Exports\SpreadsheetExportAction;
use App\Filament\Resources\PaperSubmissions\PaperSubmissionResource;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListPaperSubmissions extends ListRecords
{
    protected static string $resource = PaperSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SpreadsheetExportAction::make()
                ->label(__('Export abstracts'))
                ->authorize(fn (): bool => (bool) auth()->user()?->can('papers.export'))
                ->action(fn (array $data): BinaryFileResponse => (new PaperAbstractsExport($this->getTableQueryForExport()))
                    ->as(ExportFormat::fromData($data))
                    ->download('paper-abstracts')),
        ];
    }
}
