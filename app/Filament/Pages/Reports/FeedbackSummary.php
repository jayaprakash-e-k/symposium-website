<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\FeedbackReport;
use Filament\Support\Icons\Heroicon;

class FeedbackSummary extends ReportPage
{
    protected static ?string $slug = 'reports/feedback';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 7;

    protected static function report(): string
    {
        return FeedbackReport::class;
    }
}
