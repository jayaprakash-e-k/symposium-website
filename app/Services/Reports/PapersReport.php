<?php

namespace App\Services\Reports;

use App\Enums\PaperStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Paper submissions by status, review turnaround and reviewer workload.
 */
class PapersReport extends Report
{
    public function title(): string
    {
        return __('Paper submissions');
    }

    public function description(): string
    {
        return __('Submissions by status for each event, how quickly they were reviewed, and who reviewed them.');
    }

    public function build(ReportScope $scope): array
    {
        $papers = fn () => $scope->onDates($scope->onEvents(DB::table('paper_submissions'), 'paper_submissions.event_id'), 'paper_submissions.created_at');

        $byEvent = $papers()
            ->join('events', 'events.id', '=', 'paper_submissions.event_id')
            ->selectRaw('events.name as event, paper_submissions.status, COUNT(*) as total')
            ->groupBy('events.id', 'events.name', 'paper_submissions.status')
            ->get()
            ->groupBy('event');

        $statuses = PaperStatus::cases();
        $eventRows = $byEvent->map(function ($group, $event) use ($statuses) {
            $counts = $group->pluck('total', 'status');
            $values = array_map(fn (PaperStatus $s) => self::toInt($counts[$s->value] ?? 0), $statuses);

            return [$event, array_sum($values), ...$values];
        })->values();

        $totals = array_map(fn (PaperStatus $s) => self::toInt($eventRows->sum(fn ($r) => $r[2 + array_search($s, $statuses, true)])), $statuses);
        $total = array_sum($totals);

        // Turnaround in hours (computed in PHP: portable across MySQL and SQLite).
        $turnaround = $papers()->whereNotNull('reviewed_at')->get(['created_at', 'reviewed_at'])
            ->map(fn ($p) => CarbonImmutable::parse($p->created_at)->diffInMinutes(CarbonImmutable::parse($p->reviewed_at)) / 60)
            ->filter(fn ($h) => $h >= 0);

        $reviewers = $papers()
            ->whereNotNull('reviewed_by')
            ->leftJoin('users', 'users.id', '=', 'paper_submissions.reviewed_by')
            ->selectRaw('users.name as reviewer, paper_submissions.status, COUNT(*) as total')
            ->groupBy('users.id', 'users.name', 'paper_submissions.status')
            ->get()
            ->groupBy('reviewer')
            ->map(fn ($group, $reviewer) => [$reviewer ?: __('Unknown'), self::toInt($group->sum('total')), self::toInt($group->firstWhere('status', PaperStatus::Selected->value)?->total), self::toInt($group->firstWhere('status', PaperStatus::Rejected->value)?->total)])
            ->sortByDesc(fn ($r) => $r[1])
            ->values();

        $avg = $turnaround->isEmpty() ? null : $turnaround->avg();

        return [
            'stats' => [
                $this->stat(__('Submissions'), $total),
                $this->stat(__('Awaiting review'), $totals[array_search(PaperStatus::Pending, $statuses, true)]),
                $this->stat(__('Selected'), $totals[array_search(PaperStatus::Selected, $statuses, true)], __(':p of reviewed', ['p' => $this->percent($totals[array_search(PaperStatus::Selected, $statuses, true)], $turnaround->count())])),
                $this->stat(__('Average review time'), $avg === null ? '—' : ($avg >= 48 ? round($avg / 24, 1).' '.__('days') : round($avg, 1).' '.__('hours'))),
            ],
            'charts' => [
                $this->chart(__('Submissions by status'), 'bar', self::labels($eventRows->pluck(0)), collect($statuses)->mapWithKeys(fn (PaperStatus $s, int $i): array => [$s->getLabel() => self::numbers($eventRows->pluck(2 + $i))])->all()),
            ],
            'tables' => [
                $this->table(__('By event'), [__('Event'), __('Total'), ...array_map(fn (PaperStatus $s) => $s->getLabel(), $statuses)], $eventRows),
                $this->table(__('Reviewers'), [__('Reviewer'), __('Reviewed'), __('Selected'), __('Not selected')], $reviewers),
                $this->table(__('Review turnaround'), [__('Measure'), __('Value')], $turnaround->isEmpty() ? [] : [
                    [__('Reviewed papers'), $turnaround->count()],
                    [__('Fastest'), round($turnaround->min() ?? 0, 1).' h'],
                    [__('Average'), round($turnaround->avg() ?? 0, 1).' h'],
                    [__('Slowest'), round($turnaround->max() ?? 0, 1).' h'],
                ]),
            ],
        ];
    }
}
