<?php

namespace App\Exports;

use App\Actions\Fortify\ProfileOptions;
use App\Actions\ImportParticipants;
use App\Enums\PhoneFormat;
use App\Settings\RegionalSettings;
use Maatwebsite\Excel\Concerns\FromArray;

/**
 * Blank participant import sheet: the expected headings and one example row.
 */
class ParticipantsImportTemplate extends SpreadsheetExport implements FromArray
{
    /**
     * @return list<array<int, mixed>>
     */
    public function array(): array
    {
        $options = app(ProfileOptions::class);
        $phone = app(RegionalSettings::class)->phoneFormat();

        return [[
            'Asha Kumar',
            'asha@example.com',
            $phone === PhoneFormat::IndianMobile ? '9876543210' : $phone->placeholder(),
            'Sunrise Institute of Technology',
            'Computer Science',
            $options->degrees()[0] ?? '',
            $options->years()[0] ?? '',
            '22CS001',
        ]];
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ImportParticipants::HEADERS;
    }

    /**
     * @param  array<int, mixed>  $record
     * @return array<int, mixed>
     */
    protected function row(mixed $record): array
    {
        return $record;
    }
}
