<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Exports\ExportFormat;
use App\Exports\PaymentsExport;
use App\Exports\SpreadsheetExportAction;
use App\Filament\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected ?string $subheading = 'Online and on-spot fee payments.';

    protected function getHeaderActions(): array
    {
        return [
            SpreadsheetExportAction::make()
                ->authorize(fn (): bool => (bool) auth()->user()?->can('payments.export'))
                ->action(fn (array $data): BinaryFileResponse => (new PaymentsExport($this->getTableQueryForExport()))
                    ->as(ExportFormat::fromData($data))
                    ->download('payments')),
        ];
    }
}
