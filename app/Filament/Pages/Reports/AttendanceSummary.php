<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\AttendanceReport;
use Filament\Support\Icons\Heroicon;

class AttendanceSummary extends ReportPage
{
    protected static ?string $slug = 'reports/attendance';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 5;

    protected static function report(): string
    {
        return AttendanceReport::class;
    }
}
