<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\PapersReport;
use Filament\Support\Icons\Heroicon;

class PaperReview extends ReportPage
{
    protected static ?string $slug = 'reports/papers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 6;

    protected static function report(): string
    {
        return PapersReport::class;
    }
}
