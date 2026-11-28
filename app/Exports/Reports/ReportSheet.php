<?php

namespace App\Exports\Reports;

use App\Exports\SpreadsheetExport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * One table of a report as a worksheet.
 */
class ReportSheet extends SpreadsheetExport implements FromArray, WithTitle
{
    /**
     * @param  list<string>  $columns
     * @param  iterable<array-key, array<int, mixed>>  $rows
     */
    public function __construct(private string $title, private array $columns, private iterable $rows) {}

    /**
     * @return list<array<int, mixed>>
     */
    public function array(): array
    {
        $rows = [];

        foreach ($this->rows as $row) {
            $rows[] = array_values($row);
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return $this->columns;
    }

    public function title(): string
    {
        return $this->title;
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
