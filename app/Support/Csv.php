<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Safe CSV export: proper quoting via fputcsv and neutralised spreadsheet formulas.
 */
class Csv
{
    /**
     * Characters that make spreadsheet apps evaluate a cell as a formula.
     *
     * @var list<string>
     */
    private const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    public static function escape(mixed $value): string
    {
        if ($value instanceof \BackedEnum) {
            $value = $value->value;
        } elseif ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i');
        } elseif (is_bool($value)) {
            $value = $value ? 'Yes' : 'No';
        }

        $value = (string) ($value ?? '');

        if ($value !== '' && in_array($value[0], self::FORMULA_TRIGGERS, true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function toString(array $headers, iterable $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        self::write($handle, $headers, $rows);
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            self::write($handle, $headers, $rows);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    private static function write($handle, array $headers, iterable $rows): void
    {
        fputcsv($handle, array_map(self::escape(...), $headers), ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, array_map(self::escape(...), array_values($row)), ',', '"', '');
        }
    }
}
