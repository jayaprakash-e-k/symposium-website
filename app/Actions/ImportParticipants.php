<?php

namespace App\Actions;

use App\Actions\Fortify\ProfileOptions;
use App\Enums\ParticipantSource;
use App\Imports\ParticipantsImport;
use App\Models\User;
use App\Settings\RegionalSettings;
use App\Support\FormData;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use Throwable;

/**
 * Imports participants from an XLSX or CSV file (read with Laravel Excel).
 *
 * Expected headings: name, email, phone, college, department, degree, year_of_study, college_roll_no
 * Each new participant receives a password-reset link (no shared passwords).
 */
class ImportParticipants
{
    public const HEADERS = ['name', 'email', 'phone', 'college', 'department', 'degree', 'year_of_study', 'college_roll_no'];

    /** @var list<string> */
    public const REQUIRED_HEADERS = ['name', 'email', 'college', 'department', 'degree', 'year_of_study'];

    public const MAX_ROWS = 2000;

    public function __construct(private RegisterParticipant $registerParticipant) {}

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function handle(string $path, bool $sendInvites = true, ?string $readerType = null): array
    {
        $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];
        $readerType ??= self::readerTypeFor($path);

        if ($readerType === null) {
            return [...$result, 'errors' => ['Unsupported file type. Upload an .xlsx or .csv file.']];
        }

        try {
            $headings = Excel::toArray(new HeadingRowImport, $path, null, $readerType)[0][0] ?? [];
        } catch (Throwable $e) {
            report($e);

            return [...$result, 'errors' => ['Could not read the uploaded file.']];
        }

        $headings = array_map(fn (mixed $heading): string => Str::of(FormData::textOf($heading))->trim()->lower()->snake()->toString(), $headings);

        if (array_diff(self::REQUIRED_HEADERS, $headings) !== []) {
            return [...$result, 'errors' => ['Missing columns. Expected: '.implode(', ', self::HEADERS)]];
        }

        $import = new ParticipantsImport($this, $sendInvites);

        try {
            Excel::import($import, $path, null, $readerType);
        } catch (Throwable $e) {
            report($e);

            return [...$import->result(), 'errors' => [...$import->result()['errors'], 'Could not read the rest of the file.']];
        }

        return $import->result();
    }

    /**
     * Validate and import one spreadsheet row.
     *
     * @param  array<string, mixed>  $row  Keyed by heading.
     * @param  array{imported: int, skipped: int, errors: list<string>}  $result
     */
    public function importRow(array $row, int $line, bool $sendInvites, array &$result): void
    {
        $data = [];

        foreach (self::HEADERS as $column) {
            $data[$column] = self::cell($row[$column] ?? null);
        }

        if (array_filter($data, fn (?string $value): bool => $value !== null && $value !== '') === []) {
            return;
        }

        $data['email'] = mb_strtolower((string) ($data['email'] ?? ''));
        $data['degree'] = $this->matchOption(app(ProfileOptions::class)->degrees(), (string) ($data['degree'] ?? ''));
        $data['year_of_study'] = $this->matchOption(app(ProfileOptions::class)->years(), (string) ($data['year_of_study'] ?? ''));

        if (User::query()->where('email', $data['email'])->exists()) {
            $result['skipped']++;

            return;
        }

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => app(RegionalSettings::class)->phoneRules(required: false),
            'college' => ['required', 'string', 'max:200'],
            'department' => ['required', 'string', 'max:150'],
            'degree' => ['required', Rule::in(app(ProfileOptions::class)->degrees())],
            'year_of_study' => ['required', Rule::in(app(ProfileOptions::class)->years())],
            'college_roll_no' => ['nullable', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            $result['errors'][] = "Row {$line}: ".$validator->errors()->first();

            return;
        }

        try {
            $participant = $this->registerParticipant->handle(
                RegisterParticipant::input([...$validator->validated(), 'password' => Str::password(32)]),
                ParticipantSource::Import,
                markVerified: true,
            );

            if ($sendInvites) {
                Password::broker()->sendResetLink(['email' => $participant->user->email]);
            }

            $result['imported']++;
        } catch (Throwable $e) {
            report($e);
            $result['errors'][] = "Row {$line}: could not be imported.";
        }
    }

    /**
     * Laravel Excel reader type from the file name, falling back to the detected MIME type.
     */
    public static function readerTypeFor(string $path): ?string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['csv', 'txt'], true)) {
            return ExcelFormat::CSV;
        }

        if ($extension === 'xlsx') {
            return ExcelFormat::XLSX;
        }

        $mime = is_file($path) ? (string) mime_content_type($path) : '';

        return match (true) {
            in_array($mime, ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'], true) => ExcelFormat::XLSX,
            str_starts_with($mime, 'text/') => ExcelFormat::CSV,
            default => null,
        };
    }

    /**
     * Spreadsheet cell as trimmed text (whole numbers without a trailing ".0").
     */
    private static function cell(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) && floor($value) === $value && abs($value) < 1e15) {
            return sprintf('%.0f', $value);
        }

        return trim(FormData::textOf($value));
    }

    /**
     * Map a spreadsheet value to the configured option with the same spelling, ignoring case.
     *
     * @param  list<string>  $options
     */
    private function matchOption(array $options, string $value): string
    {
        foreach ($options as $option) {
            if (strcasecmp($option, $value) === 0) {
                return $option;
            }
        }

        return $value;
    }
}
