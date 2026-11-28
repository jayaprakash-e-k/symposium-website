<?php

namespace App\Services\Reports;

/**
 * A report produces display-ready stats, charts and tables for a scope.
 *
 * Shape returned by build():
 *  - stats:  list<array{label: string, value: string, hint?: string|null}>
 *  - charts: list<array{title: string, type: 'bar'|'line', labels: list<string>, series: list<array{label: string, values: list<int|float>}>, money?: bool}>
 *  - tables: list<array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, empty?: string}>
 */
abstract class Report
{
    abstract public function title(): string;

    abstract public function description(): string;

    /**
     * @return array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}
     */
    abstract public function build(ReportScope $scope): array;

    /**
     * Wide tables render landscape in PDF.
     */
    public function landscape(): bool
    {
        return true;
    }

    /**
     * @return array{label: string, value: string, hint: string|null}
     */
    protected function stat(string $label, string|int|float $value, ?string $hint = null): array
    {
        return ['label' => $label, 'value' => is_int($value) ? number_format($value) : (string) $value, 'hint' => $hint];
    }

    /**
     * @param  list<string>  $columns
     * @param  iterable<array<array-key, string|int|float|null>>  $rows  each row's values in column order (keys are dropped)
     * @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, empty: string}
     */
    protected function table(string $title, array $columns, iterable $rows, ?string $empty = null): array
    {
        return ['title' => $title, 'columns' => $columns, 'rows' => array_values(collect($rows)->map(fn ($r) => array_values((array) $r))->all()), 'empty' => $empty ?? $this->text('No data for the selected filters.')];
    }

    /**
     * @param  array<array-key, string>  $labels  in display order (keys are dropped)
     * @param  array<string, array<array-key, int|float>>  $series  label => values in label order (keys are dropped)
     * @return array{title: string, type: string, labels: list<string>, series: list<array{label: string, values: list<int|float>}>, money: bool}
     */
    protected function chart(string $title, string $type, array $labels, array $series, bool $money = false): array
    {
        return [
            'title' => $title,
            'type' => $type,
            'labels' => array_values($labels),
            'series' => array_values(collect($series)->map(fn (array $values, string $label) => ['label' => $label, 'values' => array_values($values)])->all()),
            'money' => $money,
        ];
    }

    /**
     * A translated line as a string (the translator may return an array for group keys).
     *
     * @param  array<string, string|int|float>  $replace
     */
    protected function text(string $key, array $replace = []): string
    {
        $line = __($key, $replace);

        return is_string($line) ? $line : $key;
    }

    protected function percent(int|float $part, int|float $whole): string
    {
        return $whole > 0 ? round($part / $whole * 100).'%' : '—';
    }
}
