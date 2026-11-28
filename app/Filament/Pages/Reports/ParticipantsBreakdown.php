<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\ParticipantsReport;
use Filament\Support\Icons\Heroicon;

class ParticipantsBreakdown extends ReportPage
{
    protected static ?string $slug = 'reports/participants';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    protected static function report(): string
    {
        return ParticipantsReport::class;
    }
}
