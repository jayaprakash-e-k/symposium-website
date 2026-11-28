<?php

namespace App\Exports\Reports;

use App\Exports\Concerns\SanitisesCells;
use App\Exports\ExportFormat;
use App\Services\Reports\Report;
use App\Services\Reports\ReportScope;
use App\Support\FormData;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A report as a workbook: a Summary sheet (scope + stats) and one sheet per table.
 *
 * CSV has no sheets, so the CSV format flattens everything into one sheet with titled sections.
 */
class ReportExport implements Export, WithMultipleSheets
{
    use SanitisesCells;

    public const MAX_SHEET_TITLE = 31;

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     */
    public function __construct(private Report $report, private ReportScope $scope, private array $data) {}

    /**
     * @return list<ReportSheet>
     */
    public function sheets(): array
    {
        if ($this->format === ExportFormat::Csv) {
            return [$this->sheet(self::sheetTitle($this->report->title()), [__('Report'), $this->report->title()], $this->flatRows())];
        }

        $sheets = [$this->sheet(__('Summary'), [__('Measure'), __('Value'), __('Note')], $this->summaryRows())];
        $used = [mb_strtolower(__('Summary'))];

        foreach ($this->data['tables'] as $table) {
            $table = FormData::from($table);
            $title = self::sheetTitle($table->string('title', __('Table')), $used);
            $used[] = mb_strtolower($title);
            $sheets[] = $this->sheet($title, $table->strings('columns'), self::rowsOf($table->get('rows')));
        }

        return $sheets;
    }

    public function download(): BinaryFileResponse
    {
        return Excel::download($this, Str::slug($this->report->title()).'-'.now()->format('Y-m-d-His').'.'.$this->format->value, $this->format->writerType());
    }

    /**
     * Excel sheet names: max 31 characters, none of []:*?/\, unique (case-insensitive), not blank.
     *
     * @param  list<string>  $used  Lower-cased titles already taken.
     */
    public static function sheetTitle(string $title, array $used = []): string
    {
        $clean = trim((string) preg_replace('/[\[\]:*?\/\\\\]+/u', ' ', $title), " '");
        $clean = preg_replace('/\s+/u', ' ', $clean) ?: 'Sheet';
        $base = mb_substr($clean, 0, self::MAX_SHEET_TITLE);
        $candidate = $base;

        for ($i = 2; in_array(mb_strtolower($candidate), $used, true); $i++) {
            $suffix = ' ('.$i.')';
            $candidate = rtrim(mb_substr($clean, 0, self::MAX_SHEET_TITLE - mb_strlen($suffix))).$suffix;
        }

        return $candidate;
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function summaryRows(): array
    {
        $rows = [
            [__('Generated'), now()->format('Y-m-d H:i'), ''],
            [__('Scope'), $this->scope->describe(), ''],
        ];

        foreach ($this->data['stats'] as $stat) {
            $rows[] = [$stat['label'], $stat['value'], $stat['hint'] ?? ''];
        }

        return $rows;
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function flatRows(): array
    {
        $rows = [...$this->summaryRows()];

        foreach ($this->data['tables'] as $table) {
            $table = FormData::from($table);
            $rows[] = [];
            $rows[] = [$table->string('title')];
            $rows[] = $table->strings('columns');

            foreach (self::rowsOf($table->get('rows')) as $row) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Table rows as lists of cell values (anything that isn't a row is skipped).
     *
     * @return list<array<int, mixed>>
     */
    private static function rowsOf(mixed $rows): array
    {
        if (! is_iterable($rows)) {
            return [];
        }

        $list = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $list[] = array_values($row);
            }
        }

        return $list;
    }

    /**
     * @param  list<string>  $columns
     * @param  iterable<array-key, array<int, mixed>>  $rows
     */
    private function sheet(string $title, array $columns, iterable $rows): ReportSheet
    {
        return (new ReportSheet($title, $columns, $rows))->as($this->format);
    }
}
