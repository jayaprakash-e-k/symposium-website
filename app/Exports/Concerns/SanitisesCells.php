<?php

namespace App\Exports\Concerns;

use App\Exports\ExportFormat;
use App\Support\FormData;
use BackedEnum;
use DateTimeInterface;
use Filament\Support\Contracts\HasLabel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use UnitEnum;

/**
 * Turns PHP values into safe spreadsheet cells.
 *
 * Cells that start with a formula trigger are prefixed with an apostrophe in CSV (spreadsheet apps
 * evaluate them on open); in XLSX every string is written as an explicit string cell instead, so it
 * is never parsed as a formula (see SpreadsheetExport::bindValue()).
 */
trait SanitisesCells
{
    /**
     * Characters that make spreadsheet apps evaluate a cell as a formula.
     *
     * @var list<string>
     */
    public const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    protected ExportFormat $format = ExportFormat::Xlsx;

    public function as(ExportFormat $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function format(): ExportFormat
    {
        return $this->format;
    }

    public static function neutralise(string $value): string
    {
        return $value !== '' && in_array($value[0], self::FORMULA_TRIGGERS, true) ? "'".$value : $value;
    }

    protected function sanitiseCell(mixed $value): mixed
    {
        if ($value instanceof HasLabel) {
            $value = $value->getLabel();
        } elseif ($value instanceof BackedEnum) {
            $value = $value->value;
        } elseif ($value instanceof UnitEnum) {
            $value = $value->name;
        }

        if ($value instanceof DateTimeInterface) {
            return $this->format === ExportFormat::Xlsx ? ExcelDate::dateTimeToExcel($value) : $value->format('Y-m-d H:i');
        }

        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if ($value === null || is_int($value) || is_float($value)) {
            return $value;
        }

        $value = FormData::textOf($value);

        return $this->format === ExportFormat::Csv ? self::neutralise($value) : $value;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return list<mixed>
     */
    protected function sanitiseRow(array $row): array
    {
        return array_map(fn (mixed $value): mixed => $this->sanitiseCell($value), array_values($row));
    }
}
