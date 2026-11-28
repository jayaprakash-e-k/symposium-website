<?php

namespace App\Exports;

use App\Support\FormData;
use Maatwebsite\Excel\Excel;

/**
 * Spreadsheet formats offered by export actions.
 */
enum ExportFormat: string
{
    case Xlsx = 'xlsx';

    case Csv = 'csv';

    public function label(): string
    {
        return match ($this) {
            self::Xlsx => 'Excel (.xlsx)',
            self::Csv => 'CSV (.csv)',
        };
    }

    public function writerType(): string
    {
        return match ($this) {
            self::Xlsx => Excel::XLSX,
            self::Csv => Excel::CSV,
        };
    }

    public function filename(string $basename): string
    {
        return $basename.'-'.now()->format('Y-m-d').'.'.$this->value;
    }

    /**
     * @param  array<string, mixed>  $data  Action form data with a `format` key.
     */
    public static function fromData(array $data): self
    {
        $format = $data['format'] ?? null;

        return $format instanceof self ? $format : (self::tryFrom(FormData::textOf($format)) ?? self::Xlsx);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $format): array => [$format->value => $format->label()])->all();
    }
}
