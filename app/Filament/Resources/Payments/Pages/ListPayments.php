<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected ?string $subheading = 'Online and on-spot fee payments.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')->label('Export CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->authorize(fn (): bool => (bool) auth()->user()?->can('payments.export'))
                ->action(fn (): StreamedResponse => PaymentResource::downloadCsv($this->getTableQueryForExport())),
        ];
    }
}
