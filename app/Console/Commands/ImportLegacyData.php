<?php

namespace App\Console\Commands;

use App\Enums\Attendance;
use App\Enums\CoordinatorPosition;
use App\Enums\EventCategory;
use App\Enums\PaperStatus;
use App\Enums\ParticipantSource;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\Feedback;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\RegistrationMember;
use App\Models\User;
use App\Settings\ContactSettings;
use App\Settings\SymposiumSettings;
use App\Support\FormData;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

#[Signature('legacy:import
    {--connection=legacy : Database connection pointing at the old erodesen_symposium database}
    {--files= : Path to the old site ppt/ upload folder (paper files are skipped when omitted)}
    {--dry-run : Run everything inside a transaction and roll it back}')]
#[Description('Import participants, coordinators, events, registrations, papers, feedback and results from the legacy PHP site')]
class ImportLegacyData extends Command
{
    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<string> */
    private array $warnings = [];

    /** @var array<string, int> legacy participant code => participant id */
    private array $participantIds = [];

    /** @var array<string, int> upper-cased legacy event name => event id */
    private array $eventIds = [];

    public function handle(): int
    {
        $legacy = DB::connection((string) $this->option('connection'));

        try {
            $legacy->getPdo();
        } catch (Throwable $e) {
            $this->error('Cannot connect to the legacy database: '.$e->getMessage());

            return self::FAILURE;
        }

        $symposiumName = $this->clean($legacy->table('admin')->value('SYMP_NAME'));

        DB::beginTransaction();

        try {
            $this->importSettings($legacy);
            $this->importEvents($legacy, $symposiumName);
            $this->importParticipants($legacy);
            $this->importCoordinators($legacy, $symposiumName);
            $this->importPapers($legacy);
            $this->importRegistrations($legacy);
            $this->importFeedback($legacy);
            $this->importResults($legacy, $symposiumName);

            if ($this->option('dry-run')) {
                DB::rollBack();
                $this->warn('Dry run: all changes rolled back.');
            } else {
                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Import failed and was rolled back: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Item', 'Imported'], collect($this->counts)->map(fn (int $n, string $k) => [$k, $n])->values()->all());

        foreach ($this->warnings as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }

    private function importSettings(Connection $legacy): void
    {
        $row = $legacy->table('admin')->first();

        if ($row === null) {
            throw new RuntimeException('The legacy admin table is empty.');
        }

        $symposium = app(SymposiumSettings::class);
        $symposium->name = $this->clean($row->SYMP_NAME) ?: $symposium->name;
        $symposium->edition = $this->clean($row->YEAR) ?: $symposium->edition;
        $symposium->vision = $this->clean($row->VISION) ?: $symposium->vision;
        $symposium->starts_at = $this->date($row->DATE) ?? $symposium->starts_at;
        $symposium->save();

        $contact = app(ContactSettings::class);
        $contact->email = $this->email($row->EMAIL) ?: $contact->email;
        $contact->faculty_coordinators = $this->coordinators([[$row->FACULTY_1, $row->FACULTY_1_NUM], [$row->FACULTY_2, $row->FACULTY_2_NUM]]);
        $contact->student_coordinators = $this->coordinators([[$row->STD_1, $row->STD_1_NUM], [$row->STD_2, $row->STD_2_NUM]]);
        $contact->social_links = collect(['WhatsApp' => $row->WHATSAPP, 'Instagram' => $row->INSTA])
            ->filter(fn ($url) => is_string($url) && str_starts_with($url, 'https://'))
            ->map(fn ($url, $platform) => ['platform' => $platform, 'url' => $url])->values()->all();
        $contact->save();

        // Admin login: keep the existing bcrypt hash so the old password still works.
        $email = $this->email($row->EMAIL);

        if ($email !== null && ! User::query()->where('email', $email)->exists()) {
            $user = $this->createUserWithHash('Administrator', $email, null, (string) $row->PASS, true);
            $user->assignRole(Role::SuperAdmin->value);
            $this->count('Admin accounts');
        }

        $this->warnings[] = 'The legacy Gmail app password was NOT imported. Configure mail in .env.';
    }

    private function importEvents(Connection $legacy, ?string $symposiumName): void
    {
        foreach ($legacy->table('event')->orderBy('EVENT_ID')->get() as $row) {
            $name = $this->clean($row->EVENTS);

            if ($name === null || $name === $symposiumName) {
                continue;
            }

            $event = Event::query()->whereRaw('UPPER(name) = ?', [mb_strtoupper($name)])->first();

            if ($event === null) {
                $isTeam = (string) $row->TEAM === '1';
                $max = max(1, (int) $row->MAX_MEM);

                $event = Event::query()->create([
                    'name' => Str::title(mb_strtolower($name)),
                    'category' => $row->TYPE === 'NON_TECHNICAL' ? EventCategory::NonTechnical : EventCategory::Technical,
                    'department' => $this->clean($row->DEPARTMENT),
                    'description' => $this->clean($row->DESCRIPTION),
                    'venue' => $this->clean($row->VENUE),
                    'starts_at' => $this->date($row->DATE),
                    'is_team' => $isTeam || str_contains(mb_strtoupper($name), 'PAPER'),
                    'min_team_size' => 1,
                    'max_team_size' => $isTeam ? $max : (str_contains(mb_strtoupper($name), 'PAPER') ? 3 : 1),
                    'registration_open' => $row->STATUS === 'OPEN',
                    'accepts_papers' => str_contains(mb_strtoupper($name), 'PAPER'),
                ]);
                $this->count('Events');
            }

            $this->eventIds[mb_strtoupper($name)] = $event->id;
        }
    }

    private function importParticipants(Connection $legacy): void
    {
        foreach ($legacy->table('users')->orderBy('ID')->cursor() as $row) {
            $code = mb_strtoupper(trim((string) $row->ID));
            $email = $this->email($row->EMAIL);

            if ($email === null) {
                $this->warnings[] = "Participant {$code} skipped: invalid email.";

                continue;
            }

            $existing = Participant::query()->where('code', $code)->first();

            if ($existing !== null) {
                $this->participantIds[$code] = $existing->id;

                continue;
            }

            if (User::query()->where('email', $email)->exists()) {
                $this->warnings[] = "Participant {$code} skipped: email {$email} already used by another account.";

                continue;
            }

            $user = $this->createUserWithHash($this->clean($row->NAME) ?? $code, $email, $this->clean($row->PHONE), (string) $row->PASS, (int) $row->VERIFY === 1);
            $user->assignRole(Role::Participant->value);

            $participant = new Participant([
                'college' => $this->clean($row->COLLEGE) ?? 'Unknown',
                'department' => $this->clean($row->DEPARTMENT) ?? 'Unknown',
                'degree' => in_array($row->DEGREE, ['BE', 'BTECH', 'ME', 'MTECH'], true) ? $row->DEGREE : 'OTHER',
                'year_of_study' => in_array($row->YEAR, ['I', 'II', 'III', 'IV', 'V'], true) ? $row->YEAR : 'I',
                'college_roll_no' => $this->clean($row->CLG_ROLL),
                'source' => ($row->MODE ?? 'ONLINE') === 'ONSPOT' ? ParticipantSource::Onspot : ParticipantSource::Import,
            ]);
            $participant->user()->associate($user);
            $participant->forceFill(['code' => $code])->save();

            if ($row->PAYMENT === 'PAID') {
                $payment = new Payment([
                    'participant_id' => $participant->getKey(),
                    'purpose' => PaymentPurpose::RegistrationFee,
                    'amount' => 0,
                    'currency' => 'INR',
                    'method' => PaymentMethod::Onspot,
                    'reference' => 'Imported from legacy site (amount not recorded)',
                ]);
                $payment->payable()->associate($participant);
                $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();
                $participant->forceFill(['fee_paid_at' => now()])->save();
            }

            $this->participantIds[$code] = $participant->id;
            $this->count('Participants');
        }
    }

    private function importCoordinators(Connection $legacy, ?string $symposiumName): void
    {
        foreach ($legacy->table('coordinator')->get() as $row) {
            $email = $this->email($row->EMAIL);

            if ($email === null || User::query()->where('email', $email)->exists()) {
                $this->warnings[] = 'Coordinator '.$row->ROLLNO.' skipped: missing or duplicate email.';

                continue;
            }

            $user = $this->createUserWithHash($this->clean($row->NAME) ?? (string) $row->ROLLNO, $email, $this->clean($row->PHONE), (string) $row->PASS, true);

            $eventName = mb_strtoupper((string) $this->clean($row->EVENT));
            $coordinator = Coordinator::query()->create([
                'user_id' => $user->getKey(),
                'identifier' => $this->clean($row->ROLLNO),
                'department' => $this->clean($row->DEPARTMENT),
                'position' => $row->POSITION === 'FACULTY' ? CoordinatorPosition::Faculty : CoordinatorPosition::Student,
            ]);

            $user->assignRole($eventName === 'ENTIRE EVENT' ? Role::OverallCoordinator->value : Role::Coordinator->value);

            if (isset($this->eventIds[$eventName])) {
                $coordinator->events()->sync([$this->eventIds[$eventName]]);
            }

            $this->count('Coordinators');
        }
    }

    private function importPapers(Connection $legacy): void
    {
        $paperEventId = collect($this->eventIds)->first(fn (int $id, string $name) => str_contains($name, 'PAPER'));

        if ($paperEventId === null) {
            return;
        }

        $sourceDir = $this->option('files') ? rtrim((string) $this->option('files'), '/') : null;

        foreach ($legacy->table('ppt_files')->get() as $row) {
            $codes = collect([$row->TL, $row->TEAM_2, $row->TEAM_3])->map(fn ($c) => mb_strtoupper(trim((string) $c)))->filter()->unique();
            $ids = $codes->map(fn ($c) => $this->participantIds[$c] ?? null)->filter();

            $leaderId = $this->participantIds[mb_strtoupper(trim((string) $row->TL))] ?? null;

            if ($leaderId === null || RegistrationMember::query()->where('event_id', $paperEventId)->whereIn('participant_id', $ids)->exists()) {
                $this->warnings[] = "Paper '{$row->TOPIC}' skipped: unknown team leader or a member is already in another team.";

                continue;
            }

            $registration = EventRegistration::query()->create(['event_id' => $paperEventId, 'leader_id' => $leaderId, 'status' => RegistrationStatus::Confirmed]);

            foreach ($ids as $participantId) {
                $registration->members()->create(['event_id' => $paperEventId, 'participant_id' => $participantId]);
            }

            $path = null;
            $file = $sourceDir === null ? '' : $sourceDir.'/'.basename((string) $row->FILENAME);

            if ($sourceDir !== null && $row->FILENAME && is_file($file)) {
                $path = 'papers/'.$paperEventId.'/'.Str::random(40).'.'.pathinfo($file, PATHINFO_EXTENSION);
                Storage::disk('local')->put($path, (string) file_get_contents($file));
            } elseif ($row->FILENAME && $sourceDir !== null) {
                $this->warnings[] = "Paper file {$row->FILENAME} not found in {$sourceDir}.";
            }

            $registration->paperSubmission()->create([
                'event_id' => $paperEventId,
                'title' => $this->clean($row->TOPIC) ?? 'Untitled',
                'abstract' => $this->clean($row->ABSTRACT) ?? '',
                'file_path' => $path,
                'original_name' => $path ? basename((string) $row->FILENAME) : null,
                'status' => match ($row->RESULT) {
                    'SELECTED' => PaperStatus::Selected,
                    'REJECTED' => PaperStatus::Rejected,
                    default => PaperStatus::Pending,
                },
            ]);

            $this->count('Paper submissions');
        }
    }

    private function importRegistrations(Connection $legacy): void
    {
        foreach ($legacy->table('user_reg_event')->get() as $row) {
            $participantId = $this->participantIds[mb_strtoupper(trim((string) $row->SYMPID))] ?? null;
            $eventId = $this->eventIds[mb_strtoupper((string) $this->clean($row->EVENT))] ?? null;

            if ($participantId === null || $eventId === null) {
                $this->count('Orphaned registrations skipped');

                continue;
            }

            $member = RegistrationMember::query()->where('event_id', $eventId)->where('participant_id', $participantId)->first();

            if ($member === null) {
                $registration = EventRegistration::query()->create(['event_id' => $eventId, 'leader_id' => $participantId, 'status' => RegistrationStatus::Confirmed]);
                $member = $registration->members()->create(['event_id' => $eventId, 'participant_id' => $participantId]);
                $this->count('Event registrations');
            }

            if (($row->ATTENDANCE ?? null) === 'ABSENT') {
                $member->update(['attendance' => Attendance::Absent]);
            }
        }
    }

    private function importFeedback(Connection $legacy): void
    {
        foreach ($legacy->table('feedback')->get() as $row) {
            $participantId = $this->participantIds[mb_strtoupper(trim((string) $row->SYMPID))] ?? null;
            $eventId = $this->eventIds[mb_strtoupper((string) $this->clean($row->EVENT))] ?? null;

            if ($participantId === null || $eventId === null) {
                continue;
            }

            $feedback = Feedback::query()->firstOrCreate(
                ['event_id' => $eventId, 'participant_id' => $participantId],
                ['rating' => max(1, min(5, (int) round((float) $row->RATING)))],
            );

            if ($feedback->wasRecentlyCreated) {
                $this->count('Feedback');
            }
        }
    }

    private function importResults(Connection $legacy, ?string $symposiumName): void
    {
        foreach ($legacy->table('event')->get() as $row) {
            $eventId = $this->eventIds[mb_strtoupper((string) $this->clean($row->EVENTS))] ?? null;

            if ($eventId === null || $this->clean($row->EVENTS) === $symposiumName) {
                continue;
            }

            foreach ([1 => $row->FIRST, 2 => $row->SECOND, 3 => $row->THIRD] as $position => $code) {
                $participantId = $this->participantIds[mb_strtoupper(trim((string) $code))] ?? null;
                $registrationId = $participantId === null ? null : RegistrationMember::query()->where('event_id', $eventId)->where('participant_id', $participantId)->value('event_registration_id');

                if ($registrationId === null) {
                    continue;
                }

                EventResult::query()->firstOrCreate(['event_id' => $eventId, 'position' => $position], ['event_registration_id' => $registrationId]);
                $this->count('Results');
            }
        }
    }

    /**
     * Create a user while preserving an existing bcrypt hash (bypasses the "hashed" cast).
     */
    private function createUserWithHash(string $name, string $email, ?string $phone, string $hash, bool $verified): User
    {
        $isBcrypt = preg_match('/^\$2[aby]\$\d{2}\$.{53}$/', $hash) === 1;

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== null && preg_match('/^[6-9]\d{9}$/', $phone) === 1 ? $phone : null,
            'password' => Str::random(40),
        ]);

        DB::table('users')->where('id', $user->getKey())->update([
            'password' => $isBcrypt ? $hash : $user->getAuthPassword(),
            'email_verified_at' => $verified ? now() : null,
        ]);

        if (! $isBcrypt) {
            $this->warnings[] = "{$email}: legacy password was not a bcrypt hash; the user must reset their password.";
        }

        return $user->refresh();
    }

    /**
     * Legacy [name, phone] pairs as contact rows, skipping empty names.
     *
     * @param  list<array{0: mixed, 1: mixed}>  $pairs
     * @return list<array{name: string, phone: string|null, role: null}>
     */
    private function coordinators(array $pairs): array
    {
        $rows = [];

        foreach ($pairs as [$name, $phone]) {
            $name = $this->clean($name);

            if ($name === null || $name === '') {
                continue;
            }

            $rows[] = ['name' => $name, 'phone' => $this->clean($phone), 'role' => null];
        }

        return $rows;
    }

    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Legacy code stored htmlspecialchars()-encoded values.
        $value = trim(html_entity_decode(FormData::textOf($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $value === '' ? null : $value;
    }

    private function email(mixed $value): ?string
    {
        $email = mb_strtolower((string) $this->clean($value));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        try {
            return is_string($value) && trim($value) !== '' ? CarbonImmutable::parse(str_replace('T', ' ', $value)) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function count(string $key): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + 1;
    }
}
