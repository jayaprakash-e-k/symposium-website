<?php

namespace App\Services\Certificates;

use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\Participant;
use App\Settings\BrandingSettings;
use App\Settings\SymposiumSettings;
use Carbon\CarbonInterface;

/**
 * The {{ variables }} a certificate template can use, their sample values and how they are resolved.
 */
class CertificateVariables
{
    public const TOKEN_PATTERN = '/\{\{\s*([a-z_]+(?:\.[a-z_]+)*)\s*\}\}/';

    public function __construct(
        private SymposiumSettings $symposium,
        private BrandingSettings $branding,
    ) {}

    /**
     * @return array<string, array{label: string, sample: string}>
     */
    public function definitions(): array
    {
        return [
            'recipient.name' => ['label' => 'Recipient name (participant or coordinator)', 'sample' => 'Asha Kumar'],
            'participant.name' => ['label' => 'Participant name', 'sample' => 'Asha Kumar'],
            'participant.code' => ['label' => 'Participant ID', 'sample' => strtoupper($this->symposium->participant_code_prefix ?: 'SYM').'0042'],
            'participant.college' => ['label' => 'College', 'sample' => 'Sunrise Institute of Technology'],
            'participant.department' => ['label' => 'Department', 'sample' => 'Computer Science and Engineering'],
            'participant.degree' => ['label' => 'Degree', 'sample' => 'BE'],
            'participant.year' => ['label' => 'Year of study', 'sample' => 'III'],
            'event.name' => ['label' => 'Event name', 'sample' => 'Code Debugging'],
            'event.date' => ['label' => 'Event date', 'sample' => '18 December 2026'],
            'event.venue' => ['label' => 'Event venue', 'sample' => 'Seminar Hall 1'],
            'event.category' => ['label' => 'Event category', 'sample' => 'Technical'],
            'department.name' => ['label' => 'Organising department', 'sample' => 'CSE'],
            'team.name' => ['label' => 'Team name (or leader name)', 'sample' => 'Null Pointers'],
            'position' => ['label' => 'Position (e.g. First place)', 'sample' => 'First place'],
            'position.ordinal' => ['label' => 'Position as 1st / 2nd / 3rd', 'sample' => '1st'],
            'position.word' => ['label' => 'Position as First / Second / Third', 'sample' => 'First'],
            'coordinator.role' => ['label' => 'Coordinator role', 'sample' => 'Student Coordinator'],
            'symposium.name' => ['label' => 'Symposium name', 'sample' => $this->symposium->name ?: 'Technova'],
            'symposium.edition' => ['label' => 'Edition', 'sample' => $this->symposium->edition ?: '2K26'],
            'symposium.full_name' => ['label' => 'Symposium name with edition', 'sample' => $this->symposium->fullName() ?: 'Technova 2K26'],
            'symposium.dates' => ['label' => 'Symposium dates', 'sample' => $this->symposiumDates() ?: '18–19 December 2026'],
            'college.name' => ['label' => 'College name', 'sample' => $this->branding->college_name ?: 'Demo College of Engineering'],
            'issued.date' => ['label' => 'Date of issue', 'sample' => now()->format('d F Y')],
            'certificate.code' => ['label' => 'Certificate verification code', 'sample' => '7KQ2-M9XD-4TRP-W8HC'],
            'certificate.verify_url' => ['label' => 'Verification link', 'sample' => url('/certificates/verify/7KQ2-M9XD-4TRP-W8HC')],
        ];
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->definitions());
    }

    /**
     * @return array<string, string>
     */
    public function samples(): array
    {
        return array_map(fn (array $meta): string => $meta['sample'], $this->definitions());
    }

    /**
     * Values for one certificate.
     *
     * @return array<string, string>
     */
    public function resolve(
        ?Participant $participant = null,
        ?Event $event = null,
        ?EventResult $result = null,
        ?Coordinator $coordinator = null,
        ?CarbonInterface $issuedAt = null,
        ?string $code = null,
    ): array {
        $participant?->loadMissing('user');
        $coordinator?->loadMissing('user');
        $result?->loadMissing('registration.leader.user');
        $position = $result?->position;

        $values = [
            'recipient.name' => $participant?->user?->name ?? $coordinator?->user?->name ?? '',
            'participant.name' => $participant?->user?->name ?? '',
            'participant.code' => $participant?->code ?? '',
            'participant.college' => $participant?->college ?? '',
            'participant.department' => $participant?->department ?? '',
            'participant.degree' => $participant?->degree ?? '',
            'participant.year' => $participant?->year_of_study ?? '',
            'event.name' => $event?->name ?? '',
            'event.date' => ($event?->starts_at ?? $this->symposium->starts_at)?->format('d F Y') ?? '',
            'event.venue' => $event?->venue ?? $this->symposium->venue ?? '',
            'event.category' => $event?->category?->getLabel() ?? '',
            'department.name' => $event?->departmentLabel() ?? ($this->symposium->organizing_departments ?? ''),
            'team.name' => $result?->registration?->label() ?? '',
            'position' => $result?->positionLabel() ?? '',
            'position.ordinal' => $position ? $this->ordinal($position) : '',
            'position.word' => $position ? $this->word($position) : '',
            'coordinator.role' => $coordinator?->position?->getLabel() ?? '',
            'symposium.name' => $this->symposium->name,
            'symposium.edition' => $this->symposium->edition,
            'symposium.full_name' => $this->symposium->fullName(),
            'symposium.dates' => $this->symposiumDates(),
            'college.name' => $this->branding->college_name,
            'issued.date' => ($issuedAt ?? now())->format('d F Y'),
            'certificate.code' => $code ?? '',
            'certificate.verify_url' => $code ? route('certificates.verify', $code) : '',
        ];

        return array_map(fn ($value): string => (string) $value, $values);
    }

    /**
     * Replace {{ tokens }} with values (unknown tokens become empty).
     *
     * @param  array<string, string>  $values
     */
    public function fill(string $content, array $values): string
    {
        return (string) preg_replace_callback(self::TOKEN_PATTERN, fn (array $m): string => $values[$m[1]] ?? '', $content);
    }

    /**
     * Tokens in the content that are not known variables.
     *
     * @return list<string>
     */
    public function unknown(string $content): array
    {
        preg_match_all(self::TOKEN_PATTERN, $content, $matches);

        return array_values(array_unique(array_diff($matches[1], $this->names())));
    }

    private function symposiumDates(): string
    {
        $start = $this->symposium->starts_at;
        $end = $this->symposium->ends_at;

        if ($start === null) {
            return '';
        }

        if ($end === null || $start->isSameDay($end)) {
            return $start->format('d F Y');
        }

        return $start->isSameMonth($end)
            ? $start->format('d').'–'.$end->format('d F Y')
            : $start->format('d F').' – '.$end->format('d F Y');
    }

    private function ordinal(int $n): string
    {
        $suffix = in_array($n % 100, [11, 12, 13], true) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');

        return $n.$suffix;
    }

    private function word(int $n): string
    {
        return [1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', 5 => 'Fifth'][$n] ?? $this->ordinal($n);
    }
}
