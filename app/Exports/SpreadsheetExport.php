<?php

namespace App\Exports;

use App\Exports\Concerns\SanitisesCells;
use App\Support\Money;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Base for tabular exports: bold frozen header, capped auto widths, money and date columns,
 * formula-safe cells, zeros kept as zeros (strict null comparison) and a UTF-8 BOM for CSV (so Excel shows non-ASCII names correctly).
 *
 * Subclasses add a data source (FromQuery, FromArray, …) and implement headings() and row().
 */
abstract class SpreadsheetExport extends DefaultValueBinder implements ShouldAutoSize, WithColumnFormatting, WithCustomCsvSettings, WithCustomValueBinder, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    use SanitisesCells;

    public const MAX_COLUMN_WIDTH = 60;

    /**
     * One record as a row of raw values, or a list of rows when a record spans several lines.
     *
     * @return array<int, mixed>|list<array<int, mixed>>
     */
    abstract protected function row(mixed $record): array;

    /**
     * 0-based indexes of columns holding amounts in minor units (paise, cents).
     *
     * @return list<int>
     */
    protected function moneyColumns(): array
    {
        return [];
    }

    /**
     * 0-based indexes of columns holding dates and times.
     *
     * @return list<int>
     */
    protected function dateColumns(): array
    {
        return [];
    }

    /**
     * @return array<int, mixed>|list<array<int, mixed>>
     */
    public function map(mixed $row): array
    {
        $values = $this->row($row);

        if ($values !== [] && is_array($values[array_key_first($values)])) {
            return array_map(fn (mixed $line): array => $this->prepare(is_array($line) ? array_values($line) : [$line]), array_values($values));
        }

        return $this->prepare($values);
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if ($this->format === ExportFormat::Xlsx && is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * @return array<int|string, mixed>
     */
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    /**
     * Excel number format for money in the configured currency. Indian locales group in lakhs and
     * crores (1,23,45,678.00); others use thousands (12,345,678.00).
     */
    public static function moneyFormat(): string
    {
        $symbol = '"'.str_replace('"', '', Money::symbol()).'"';

        if (! str_ends_with(Money::locale(), '_IN')) {
            return $symbol.'#,##0.00';
        }

        return '[>=10000000]'.$symbol.'#\\,##\\,##\\,##0.00;[>=100000]'.$symbol.'#\\,##\\,##0.00;'.$symbol.'#,##0.00';
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        $formats = [];

        foreach ($this->moneyColumns() as $index) {
            $formats[Coordinate::stringFromColumnIndex($index + 1)] = self::moneyFormat();
        }

        foreach ($this->dateColumns() as $index) {
            $formats[Coordinate::stringFromColumnIndex($index + 1)] = 'yyyy-mm-dd hh:mm';
        }

        return $formats;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return ['use_bom' => true];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                self::capColumnWidths($event->sheet->getDelegate());
            },
        ];
    }

    public function download(string $basename): BinaryFileResponse
    {
        return Excel::download($this, $this->format->filename($basename), $this->format->writerType());
    }

    /**
     * Auto-size columns, but wrap very long text (abstracts, addresses) instead of making huge columns.
     */
    public static function capColumnWidths(Worksheet $sheet): void
    {
        $sheet->calculateColumnWidths();

        foreach ($sheet->getColumnDimensions() as $column => $dimension) {
            if ($dimension->getWidth() > self::MAX_COLUMN_WIDTH) {
                $dimension->setAutoSize(false)->setWidth(self::MAX_COLUMN_WIDTH);
                $sheet->getStyle($column.':'.$column)->getAlignment()->setWrapText(true);
            }
        }
    }

    /**
     * @param  array<int, mixed>  $row
     * @return list<mixed>
     */
    private function prepare(array $row): array
    {
        $row = array_values($row);

        foreach ($this->moneyColumns() as $index) {
            if (isset($row[$index]) && is_numeric($row[$index])) {
                $row[$index] = round(((int) $row[$index]) / 100, 2);
            }
        }

        return $this->sanitiseRow($row);
    }
}
