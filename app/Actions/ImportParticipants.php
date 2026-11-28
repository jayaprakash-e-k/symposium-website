<?php

namespace App\Actions;

use App\Actions\Fortify\ProfileOptions;
use App\Enums\ParticipantSource;
use App\Models\User;
use App\Settings\RegionalSettings;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Imports participants from a CSV file.
 *
 * Expected header: name,email,phone,college,department,degree,year_of_study,college_roll_no
 * Each new participant receives a password-reset link (no shared passwords).
 */
class ImportParticipants
{
    public const HEADERS = ['name', 'email', 'phone', 'college', 'department', 'degree', 'year_of_study', 'college_roll_no'];

    public const MAX_ROWS = 2000;

    public function __construct(private RegisterParticipant $registerParticipant) {}

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function handle(string $path, bool $sendInvites = true): array
    {
        $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [...$result, 'errors' => ['Could not read the uploaded file.']];
        }

        $header = fgetcsv($handle, null, ',', '"', '');
        $header = array_map(fn ($h) => Str::of((string) $h)->replace("\xEF\xBB\xBF", '')->trim()->lower()->snake()->toString(), $header ?: []);

        if (array_diff(['name', 'email', 'college', 'department', 'degree', 'year_of_study'], $header) !== []) {
            fclose($handle);

            return [...$result, 'errors' => ['Missing columns. Expected: '.implode(', ', self::HEADERS)]];
        }

        $line = 1;

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;

            if ($line > self::MAX_ROWS + 1) {
                $result['errors'][] = 'Stopped after '.self::MAX_ROWS.' rows.';
                break;
            }

            if ($row === [null] || array_filter($row, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }

            $data = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
            $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
            $data['email'] = mb_strtolower((string) ($data['email'] ?? ''));
            $data['degree'] = $this->matchOption(app(ProfileOptions::class)->degrees(), (string) ($data['degree'] ?? ''));
            $data['year_of_study'] = $this->matchOption(app(ProfileOptions::class)->years(), (string) ($data['year_of_study'] ?? ''));

            if (User::query()->where('email', $data['email'])->exists()) {
                $result['skipped']++;

                continue;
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

                continue;
            }

            try {
                $participant = $this->registerParticipant->handle(
                    [...$validator->validated(), 'password' => Str::password(32)],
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

        fclose($handle);

        return $result;
    }

    /**
     * Map a CSV value to the configured option with the same spelling, ignoring case.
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
