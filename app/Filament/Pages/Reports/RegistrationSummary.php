<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\OverviewReport;
use Filament\Support\Icons\Heroicon;

class RegistrationSummary extends ReportPage
{
    protected static ?string $slug = 'reports/overview';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static ?int $navigationSort = 1;

    protected static function report(): string
    {
        return OverviewReport::class;
    }
}
