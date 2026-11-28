<?php

namespace App\Services\Reports;

use App\Models\Feedback;
use Illuminate\Support\Facades\DB;

/**
 * Ratings per event, rating distribution and recent comments.
 */
class FeedbackReport extends Report
{
    public const COMMENTS_LIMIT = 25;

    public function title(): string
    {
        return __('Feedback');
    }

    public function description(): string
    {
        return __('Average rating and rating distribution for each event, with the latest written comments.');
    }

    public function build(ReportScope $scope): array
    {
        $feedback = fn () => $scope->onDates($scope->onEvents(DB::table('feedback'), 'feedback.event_id'), 'feedback.created_at');

        $byEvent = $feedback()
            ->join('events', 'events.id', '=', 'feedback.event_id')
            ->selectRaw('events.name as event, feedback.rating, COUNT(*) as total')
            ->groupBy('events.id', 'events.name', 'feedback.rating')
            ->get()
            ->groupBy('event');

        $rows = $byEvent->map(function ($group, $event) {
            $dist = $group->pluck('total', 'rating');
            $count = self::toInt($group->sum('total'));
            $sum = $group->sum(fn ($r) => $r->rating * $r->total);

            return [$event, $count, $count ? number_format($sum / $count, 2) : '—', ...array_map(fn ($star) => self::toInt($dist[$star] ?? 0), [5, 4, 3, 2, 1])];
        })->sortByDesc(fn ($r) => (float) $r[2])->values();

        $overall = $feedback()->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
        $total = self::toInt($overall->total ?? 0);
        $average = (float) ($overall->average ?? 0);
        $distribution = $feedback()->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');

        $comments = $scope->onDates($scope->onEvents(Feedback::query()->whereNotNull('comments')->where('comments', '!=', ''), 'feedback.event_id'), 'feedback.created_at')
            ->with(['event:id,name', 'participant:id,user_id,code', 'participant.user:id,name'])
            ->latest()
            ->limit(self::COMMENTS_LIMIT)
            ->get();

        $best = $rows->first();

        return [
            'stats' => [
                $this->stat(__('Responses'), $total),
                $this->stat(__('Average rating'), $total > 0 ? number_format($average, 2).' / 5' : '—'),
                $this->stat(__('5-star share'), $this->percent(self::toInt($distribution[5] ?? 0), $total)),
                $this->stat(__('Top rated'), $best[0] ?? '—', $best ? $this->text(':r from :n responses', ['r' => $best[2], 'n' => $best[1]]) : null),
            ],
            'charts' => [
                $this->chart(__('Rating distribution'), 'bar', ['5 ★', '4 ★', '3 ★', '2 ★', '1 ★'], [__('Responses') => array_map(fn ($s) => self::toInt($distribution[$s] ?? 0), [5, 4, 3, 2, 1])]),
            ],
            'tables' => [
                $this->table(__('By event'), [__('Event'), __('Responses'), __('Average'), '5 ★', '4 ★', '3 ★', '2 ★', '1 ★'], $rows),
                $this->table(__('Latest comments'), [__('Date'), __('Event'), __('Participant'), __('Rating'), __('Comment')], $comments->map(fn (Feedback $f) => [
                    $f->created_at?->format('d M Y'), $f->event->name, $f->participant->user->name.' ('.$f->participant->code.')', $f->rating, $f->comments,
                ])),
            ],
        ];
    }
}
