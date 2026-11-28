<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\ResultsReport;
use Filament\Support\Icons\Heroicon;

class ResultsLeaderboard extends ReportPage
{
    protected static ?string $slug = 'reports/results';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 8;

    protected static function report(): string
    {
        return ResultsReport::class;
    }
}
