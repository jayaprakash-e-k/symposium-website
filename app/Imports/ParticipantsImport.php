<?php

namespace App\Imports;

use App\Actions\ImportParticipants;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Reads participant rows from an XLSX or CSV file in chunks and hands each row to ImportParticipants.
 *
 * CSV cells are read as text (so roll numbers keep leading zeros and phone numbers stay intact).
 */
class ParticipantsImport extends StringValueBinder implements ToCollection, WithChunkReading, WithCustomValueBinder, WithHeadingRow
{
    /**
     * Spreadsheet line of the last row handed over (line 1 is the heading row).
     */
    private int $line = 1;

    private bool $stopped = false;

    /**
     * @var array{imported: int, skipped: int, errors: list<string>}
     */
    private array $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];

    public function __construct(private ImportParticipants $importer, private bool $sendInvites = true) {}

    public function collection(Collection $collection): void
    {
        foreach ($collection as $row) {
            $this->line++;

            if ($this->stopped) {
                return;
            }

            if ($this->line > ImportParticipants::MAX_ROWS + 1) {
                $this->stopped = true;
                $this->result['errors'][] = 'Stopped after '.ImportParticipants::MAX_ROWS.' rows.';

                return;
            }

            $this->importer->importRow(self::cells($row), $this->line, $this->sendInvites, $this->result);
        }
    }

    public function chunkSize(): int
    {
        return 500;
    }

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function result(): array
    {
        return $this->result;
    }

    /**
     * A sheet row keyed by heading (rows that aren't arrays or collections come back empty).
     *
     * @return array<string, mixed>
     */
    private static function cells(mixed $row): array
    {
        $cells = [];

        foreach ($row instanceof Collection ? $row->all() : (is_array($row) ? $row : []) as $heading => $value) {
            $cells[(string) $heading] = $value;
        }

        return $cells;
    }
}
