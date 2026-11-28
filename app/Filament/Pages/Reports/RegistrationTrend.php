<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\TrendReport;
use Filament\Support\Icons\Heroicon;

class RegistrationTrend extends ReportPage
{
    protected static ?string $slug = 'reports/trend';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?int $navigationSort = 2;

    protected static function report(): string
    {
        return TrendReport::class;
    }
}
