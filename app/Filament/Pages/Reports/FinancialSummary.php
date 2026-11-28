<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\FinancialReport;
use Filament\Support\Icons\Heroicon;

class FinancialSummary extends ReportPage
{
    protected static ?string $slug = 'reports/financial';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('reports.view') && (bool) auth()->user()?->can('reports.financial');
    }

    protected static function report(): string
    {
        return FinancialReport::class;
    }
}
