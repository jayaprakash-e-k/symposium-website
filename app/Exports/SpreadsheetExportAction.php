<?php

namespace App\Exports;

use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * A Filament action that asks for the spreadsheet format (XLSX by default, or CSV) before downloading.
 * Read the chosen format in the action closure with ExportFormat::fromData($data).
 */
final class SpreadsheetExportAction
{
    public static function make(string $name = 'exportSpreadsheet'): Action
    {
        return Action::make($name)
            ->label(__('Export spreadsheet'))
            ->icon(Heroicon::OutlinedTableCells)
            ->color('gray')
            ->modalHeading(__('Export spreadsheet'))
            ->modalDescription(__('Exports the rows that match the current filters and search.'))
            ->modalSubmitActionLabel(__('Download'))
            ->modalWidth(Width::Medium)
            ->schema([
                ToggleButtons::make('format')
                    ->label(__('Format'))
                    ->options(ExportFormat::options())
                    ->default(ExportFormat::Xlsx->value)
                    ->inline()
                    ->required(),
            ]);
    }
}
