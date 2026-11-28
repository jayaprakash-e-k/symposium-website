<?php

namespace App\Services\Reports;

use App\Models\EventResult;
use App\Models\RegistrationMember;
use Illuminate\Support\Facades\DB;

/**
 * Winners per event and a college leaderboard.
 *
 * Each distinct college represented in a winning team receives that position's points.
 */
class ResultsReport extends Report
{
    /** @var array<int, int> position => points */
    public const POINTS = [1 => 5, 2 => 3, 3 => 1];

    public function title(): string
    {
        return __('Results & leaderboard');
    }

    public function description(): string
    {
        return __('Winning teams for every event and a college leaderboard (1st = :a, 2nd = :b, 3rd = :c points).', ['a' => self::POINTS[1], 'b' => self::POINTS[2], 'c' => self::POINTS[3]]);
    }

    public function build(ReportScope $scope): array
    {
        $results = $scope->onEvents(EventResult::query(), 'event_results.event_id')
            ->with(['event:id,name', 'registration:id,team_name,leader_id', 'registration.members:id,event_registration_id,participant_id', 'registration.members.participant:id,user_id,code,college', 'registration.members.participant.user:id,name'])
            ->orderBy('event_id')
            ->orderBy('position')
            ->get();

        $winners = $results->map(function (EventResult $result) {
            $members = $result->registration->members->map(fn (RegistrationMember $m) => $m->participant);

            return [
                $result->event->name,
                $result->positionLabel(),
                $result->registration->team_name ?: ($members->first()->user->name ?? '—'),
                $members->map(fn ($p) => $p->user->name.' ('.$p->code.')')->implode(', '),
                $members->pluck('college')->unique()->implode(', '),
                self::POINTS[$result->position] ?? 0,
            ];
        });

        $points = [];
        $medals = [];

        foreach ($results as $result) {
            foreach ($result->registration->members->pluck('participant.college')->filter()->unique() as $college) {
                if (! is_string($college)) {
                    continue;
                }

                $points[$college] = ($points[$college] ?? 0) + (self::POINTS[$result->position] ?? 0);
                $medals[$college][$result->position] = ($medals[$college][$result->position] ?? 0) + 1;
            }
        }

        $participation = $scope->onEvents(DB::table('registration_members'), 'registration_members.event_id')
            ->join('participants', 'participants.id', '=', 'registration_members.participant_id')
            ->selectRaw('participants.college, COUNT(DISTINCT participants.id) as people, COUNT(*) as entries')
            ->groupBy('participants.college')
            ->get()
            ->keyBy('college');

        $leaderboard = collect(array_unique([...array_keys($points), ...$participation->keys()->all()]))
            ->map(fn ($college) => [
                $college,
                $points[$college] ?? 0,
                $medals[$college][1] ?? 0,
                $medals[$college][2] ?? 0,
                $medals[$college][3] ?? 0,
                self::toInt($participation[$college]->people ?? 0),
                self::toInt($participation[$college]->entries ?? 0),
            ])
            ->sortBy(fn ($r) => [-$r[1], -$r[2], -$r[5], $r[0]])
            ->values()
            ->map(fn ($r, $i) => [$i + 1, ...$r]);

        $leader = $leaderboard->first();

        return [
            'stats' => [
                $this->stat(__('Events with results'), $results->pluck('event_id')->unique()->count(), __('of :n events', ['n' => $scope->events()->count()])),
                $this->stat(__('Podium places'), $results->count()),
                $this->stat(__('Colleges on the board'), count($points)),
                $this->stat(__('Leading college'), $leader && $leader[2] > 0 ? $leader[1] : '—', $leader && $leader[2] > 0 ? $this->text(':n points', ['n' => $leader[2]]) : null),
            ],
            'charts' => [
                $this->chart(__('Top colleges by points'), 'bar', self::labels($leaderboard->take(10)->pluck(1)), [__('Points') => self::numbers($leaderboard->take(10)->pluck(2))]),
            ],
            'tables' => [
                $this->table(__('College leaderboard'), [__('Rank'), __('College'), __('Points'), __('1st'), __('2nd'), __('3rd'), __('Participants'), __('Entries')], $leaderboard),
                $this->table(__('Winners by event'), [__('Event'), __('Place'), __('Team'), __('Members'), __('College'), __('Points')], $winners, __('No results have been declared yet.')),
            ],
        ];
    }
}
