<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentStatus;
use App\Support\Csv;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CsvTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function formulaCells(): array
    {
        return [
            'equals' => ['=HYPERLINK("http://evil")', "'=HYPERLINK(\"http://evil\")"],
            'plus' => ['+91 99999', "'+91 99999"],
            'minus' => ['-2+3', "'-2+3"],
            'at' => ['@SUM(A1)', "'@SUM(A1)"],
            'tab' => ["\t=1", "'\t=1"],
            'carriage return' => ["\r=1", "'\r=1"],
            'plain' => ['Alice', 'Alice'],
        ];
    }

    #[DataProvider('formulaCells')]
    public function test_formula_leading_characters_are_neutralised(string $input, string $expected): void
    {
        $this->assertSame($expected, Csv::escape($input));
    }

    public function test_values_with_commas_quotes_and_newlines_stay_in_one_cell(): void
    {
        $csv = Csv::toString(['Name', 'College'], [
            ['Alice "A"', "St. Mary's, Erode\nTamil Nadu"],
            ['=cmd|calc', PaymentStatus::Paid],
        ]);

        $rows = array_map(fn ($line) => $line, iterator_to_array($this->parse($csv)));

        $this->assertSame(['Name', 'College'], $rows[0]);
        $this->assertSame(['Alice "A"', "St. Mary's, Erode\nTamil Nadu"], $rows[1]);
        $this->assertSame(["'=cmd|calc", 'paid'], $rows[2]);
    }

    /**
     * @return \Generator<int, array<int, string|null>>
     */
    private function parse(string $csv): \Generator
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csv);
        rewind($handle);

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            yield $row;
        }

        fclose($handle);
    }
}
