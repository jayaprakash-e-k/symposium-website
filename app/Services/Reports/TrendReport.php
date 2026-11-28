<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Daily sign-ups and event registrations over a date range.
 */
class TrendReport extends Report
{
    /** Default window when no dates are chosen. */
    public const DEFAULT_DAYS = 45;

    public function title(): string
    {
        return __('Registration trend');
    }

    public function description(): string
    {
        return __('Daily participant sign-ups and event registrations, with running totals and the busiest days.');
    }

    public function build(ReportScope $scope): array
    {
        $until = ($scope->until ?? CarbonImmutable::now())->endOfDay();
        $from = ($scope->from ?? $until->subDays(self::DEFAULT_DAYS - 1))->startOfDay();

        $signups = $this->daily($scope->onParticipants(DB::table('participants')), 'participants.created_at', $from, $until);
        $registrations = $this->daily($scope->onEvents(DB::table('event_registrations'), 'event_registrations.event_id'), 'event_registrations.created_at', $from, $until);

        $days = collect(CarbonPeriod::create($from, '1 day', $until)->toArray())->map(fn ($d) => $d->toDateString());
        $signupSeries = $days->map(fn ($d) => self::toInt($signups[$d] ?? 0));
        $registrationSeries = $days->map(fn ($d) => self::toInt($registrations[$d] ?? 0));

        $running = 0;
        $cumulative = $signupSeries->map(function (int $n) use (&$running) {
            return $running += $n;
        });

        $peak = $signupSeries->max();
        $peakIndex = $peak === null ? false : $signupSeries->search($peak);
        $peakDay = $peakIndex === false ? null : $days->get($peakIndex);
        $totalSignups = array_sum($signupSeries->all());

        $top = $days->map(fn ($d, $i) => [$d, $signupSeries[$i], $registrationSeries[$i]])
            ->sortByDesc(fn ($r) => $r[1] * 1000 + $r[2])
            ->take(5)
            ->map(fn ($r) => [CarbonImmutable::parse($r[0])->format('D, d M Y'), $r[1], $r[2]])
            ->values();

        $labels = $days->map(fn ($d) => CarbonImmutable::parse($d)->format('d M'))->all();

        return [
            'stats' => [
                $this->stat(__('Sign-ups'), $totalSignups, $from->format('d M').' – '.$until->format('d M Y')),
                $this->stat(__('Event registrations'), array_sum($registrationSeries->all())),
                $this->stat(__('Average per day'), number_format($totalSignups / max(1, $days->count()), 1)),
                $this->stat(__('Busiest day'), $totalSignups > 0 && $peakDay !== null ? CarbonImmutable::parse($peakDay)->format('d M') : '—', $totalSignups > 0 ? $this->text(':n sign-ups', ['n' => self::toInt($signupSeries->max())]) : null),
            ],
            'charts' => [
                $this->chart(__('Daily activity'), 'line', $labels, [__('Sign-ups') => $signupSeries->all(), __('Event registrations') => $registrationSeries->all()]),
                $this->chart(__('Cumulative sign-ups'), 'line', $labels, [__('Total participants') => $cumulative->all()]),
            ],
            'tables' => [
                $this->table(__('Busiest days'), [__('Day'), __('Sign-ups'), __('Event registrations')], $top),
                $this->table(__('Daily breakdown'), [__('Day'), __('Sign-ups'), __('Event registrations'), __('Running total')], $days->map(fn ($d, $i) => [CarbonImmutable::parse($d)->format('d M Y'), $signupSeries[$i], $registrationSeries[$i], $cumulative[$i]])->reverse()->values()),
            ],
        ];
    }

    /**
     * @return array<string, int> date => count
     */
    private function daily(Builder $query, string $column, CarbonImmutable $from, CarbonImmutable $until): array
    {
        return $query
            ->whereBetween($column, [$from, $until])
            ->selectRaw(match ($column) {
                'participants.created_at' => 'DATE(participants.created_at) as day, COUNT(*) as total',
                'event_registrations.created_at' => 'DATE(event_registrations.created_at) as day, COUNT(*) as total',
                default => throw new InvalidArgumentException("Unknown date column [{$column}]."),
            })
            ->groupBy('day')
            ->pluck('total', 'day')
            ->map(fn ($n) => self::toInt($n))
            ->all();
    }
}
