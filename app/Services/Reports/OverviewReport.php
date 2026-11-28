<?php

namespace App\Services\Reports;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Registration summary per event and per department.
 */
class OverviewReport extends Report
{
    public function title(): string
    {
        return __('Registration summary');
    }

    public function description(): string
    {
        return __('Teams, participants and payment status for every event, with capacity fill and department totals.');
    }

    public function build(ReportScope $scope): array
    {
        $dated = fn (Builder $q) => $scope->onDates($q, 'event_registrations.created_at');

        $events = $scope->events()
            ->with('departmentRecord:id,name,short_name')
            ->withCount([
                'registrations as teams' => fn (Builder $q) => $dated($q->where('status', '!=', RegistrationStatus::Cancelled->value)),
                'registrations as confirmed' => fn (Builder $q) => $dated($q->where('status', RegistrationStatus::Confirmed->value)),
                'registrations as pending' => fn (Builder $q) => $dated($q->where('status', RegistrationStatus::PendingPayment->value)),
                'members as participants' => fn (Builder $q) => $scope->onDates($q, 'registration_members.created_at'),
            ])
            ->ordered()
            ->get();

        // teams / participants / confirmed / pending are withCount() aggregates from the query above.
        $rows = $events->map(fn (Event $e): array => [
            $e->name,
            $e->departmentLabel() ?? '—',
            $e->category->getLabel(),
            $e->getAttribute('teams'),
            $e->getAttribute('participants'),
            $e->getAttribute('confirmed'),
            $e->getAttribute('pending'),
            $e->capacity ?? '—',
            $e->capacity ? $this->percent(self::toInt($e->getAttribute('teams')), $e->capacity) : '—',
        ]);

        $departments = $events->groupBy(fn (Event $e) => $e->departmentLabel() ?? __('Unassigned'))
            ->map(fn ($group, $label) => [$label, $group->count(), $group->sum('teams'), $group->sum('participants'), $group->sum('pending')])
            ->sortByDesc(fn ($row) => $row[3])
            ->values();

        $distinctParticipants = $scope->onDates($scope->onEvents(DB::table('registration_members')), 'created_at')->distinct()->count('participant_id');

        return [
            'stats' => [
                $this->stat(__('Events'), $events->count()),
                $this->stat(__('Teams / entries'), self::toInt($events->sum('teams'))),
                $this->stat(__('Unique participants'), $distinctParticipants, __(':n seats taken', ['n' => number_format(self::toInt($events->sum('participants')))])),
                $this->stat(__('Awaiting payment'), self::toInt($events->sum('pending'))),
            ],
            'charts' => [
                $this->chart(__('Participants per event'), 'bar', self::labels($events->pluck('name')), [__('Participants') => self::numbers($events->pluck('participants')), __('Teams') => self::numbers($events->pluck('teams'))]),
            ],
            'tables' => [
                $this->table(__('By event'), [__('Event'), __('Department'), __('Category'), __('Teams'), __('Participants'), __('Confirmed'), __('Awaiting payment'), __('Capacity'), __('Filled')], $rows),
                $this->table(__('By department'), [__('Department'), __('Events'), __('Teams'), __('Participants'), __('Awaiting payment')], $departments),
            ],
        ];
    }
}
