<?php

namespace App\Services\Reports;

use App\Enums\ParticipantSource;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Who registered: colleges, departments, degrees, years, sources, verification and fee status.
 */
class ParticipantsReport extends Report
{
    public const TOP_COLLEGES = 12;

    public function title(): string
    {
        return __('Participants');
    }

    public function description(): string
    {
        return __('Breakdown of participants by college, department, degree, year, sign-up source, verification and fee status.');
    }

    public function build(ReportScope $scope): array
    {
        $base = fn (): Builder => $scope->onDates($scope->onParticipants(DB::table('participants')), 'participants.created_at');

        $total = $base()->count();
        $verified = $base()->join('users', 'users.id', '=', 'participants.user_id')->whereNotNull('users.email_verified_at')->count();
        $paid = $base()->whereNotNull('participants.fee_paid_at')->count();

        $breakdown = fn (string $column): array => $base()
            ->selectRaw(match ($column) {
                'college' => 'participants.college as label, COUNT(*) as total',
                'department' => 'participants.department as label, COUNT(*) as total',
                'degree' => 'participants.degree as label, COUNT(*) as total',
                'year_of_study' => 'participants.year_of_study as label, COUNT(*) as total',
                'source' => 'participants.source as label, COUNT(*) as total',
                default => throw new InvalidArgumentException("Unknown participant column [{$column}]."),
            })
            ->groupBy("participants.{$column}")
            ->orderByDesc('total')
            ->orderBy('label')
            ->pluck('total', 'label')
            ->map(fn ($n) => self::toInt($n))
            ->all();

        $colleges = $breakdown('college');
        $topColleges = array_slice($colleges, 0, self::TOP_COLLEGES, true);
        $others = array_sum(array_slice($colleges, self::TOP_COLLEGES));

        if ($others > 0) {
            $topColleges[__('Other colleges (:n)', ['n' => count($colleges) - self::TOP_COLLEGES])] = $others;
        }

        $rows = fn (array $data): array => collect($data)->map(fn (int $n, $label) => [$label === '' ? '—' : (string) $label, $n, $this->percent($n, $total)])->values()->all();

        $sources = collect($breakdown('source'))->mapWithKeys(fn (int $n, $value) => [ParticipantSource::tryFrom((string) $value)?->getLabel() ?? (string) $value => $n])->all();

        return [
            'stats' => [
                $this->stat(__('Participants'), $total),
                $this->stat(__('Colleges'), count($colleges)),
                $this->stat(__('Email verified'), $this->percent($verified, $total), __(':n of :total', ['n' => number_format($verified), 'total' => number_format($total)])),
                $this->stat(__('Registration fee paid'), $this->percent($paid, $total), __(':n of :total', ['n' => number_format($paid), 'total' => number_format($total)])),
            ],
            'charts' => [
                $this->chart(__('Top colleges'), 'bar', array_map('strval', array_keys($topColleges)), [__('Participants') => array_values($topColleges)]),
            ],
            'tables' => [
                $this->table(__('By college'), [__('College'), __('Participants'), __('Share')], $rows($colleges)),
                $this->table(__('By department'), [__('Department'), __('Participants'), __('Share')], $rows($breakdown('department'))),
                $this->table(__('By degree'), [__('Degree'), __('Participants'), __('Share')], $rows($breakdown('degree'))),
                $this->table(__('By year of study'), [__('Year'), __('Participants'), __('Share')], $rows($breakdown('year_of_study'))),
                $this->table(__('By sign-up source'), [__('Source'), __('Participants'), __('Share')], $rows($sources)),
                $this->table(__('Status'), [__('Status'), __('Participants'), __('Share')], [
                    [__('Email verified'), $verified, $this->percent($verified, $total)],
                    [__('Not verified'), $total - $verified, $this->percent($total - $verified, $total)],
                    [__('Registration fee paid'), $paid, $this->percent($paid, $total)],
                    [__('Registration fee unpaid'), $total - $paid, $this->percent($total - $paid, $total)],
                ]),
            ],
        ];
    }

    public function landscape(): bool
    {
        return false;
    }
}
