<?php

namespace App\Services\Reports;

use App\Enums\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Event attendance (present / absent / unmarked) and symposium check-ins.
 */
class AttendanceReport extends Report
{
    public function title(): string
    {
        return __('Attendance & check-in');
    }

    public function description(): string
    {
        return __('Present, absent and unmarked members per event, plus symposium check-ins over time and by staff member.');
    }

    public function build(ReportScope $scope): array
    {
        $events = $scope->events()->ordered()->get(['events.id', 'events.name', 'events.starts_at'])->keyBy('id');

        $counts = DB::table('registration_members')
            ->whereIn('event_id', $events->keys()->all())
            ->selectRaw('event_id, attendance, COUNT(*) as total')
            ->groupBy('event_id', 'attendance')
            ->get()
            ->groupBy('event_id');

        $rows = $events->map(function ($event) use ($counts) {
            $byStatus = ($counts[$event->id] ?? collect())->pluck('total', 'attendance');
            $present = (int) ($byStatus[Attendance::Present->value] ?? 0);
            $absent = (int) ($byStatus[Attendance::Absent->value] ?? 0);
            $unmarked = (int) ($byStatus[''] ?? 0); // NULL attendance is keyed as '' by pluck()
            $total = $present + $absent + $unmarked;

            return [$event->name, $event->starts_at?->format('d M, H:i') ?? '—', $total, $present, $absent, $unmarked, $this->percent($present, $present + $absent)];
        })->values();

        $checkins = fn () => $scope->onDates($scope->onParticipants(DB::table('participants')->whereNotNull('participants.checked_in_at')), 'participants.checked_in_at');

        $byDay = $checkins()->selectRaw('DATE(checked_in_at) as day, COUNT(*) as total')->groupBy('day')->orderBy('day')->pluck('total', 'day');
        $byStaff = $checkins()
            ->leftJoin('users', 'users.id', '=', 'participants.checked_in_by')
            ->selectRaw('users.name as staff, COUNT(*) as total')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->get();

        $participantsInScope = $scope->onParticipants(DB::table('participants'))->count();
        $checkedIn = (int) $byDay->sum();
        $present = (int) $rows->sum(fn ($r) => $r[3]);
        $absent = (int) $rows->sum(fn ($r) => $r[4]);

        return [
            'stats' => [
                $this->stat(__('Checked in'), $checkedIn, __(':p of participants', ['p' => $this->percent($checkedIn, $participantsInScope)])),
                $this->stat(__('Present (event seats)'), $present),
                $this->stat(__('Absent'), $absent),
                $this->stat(__('Attendance rate'), $this->percent($present, $present + $absent), __('of members marked')),
            ],
            'charts' => [
                $this->chart(__('Attendance per event'), 'bar', $rows->pluck(0)->all(), [__('Present') => $rows->pluck(3)->all(), __('Absent') => $rows->pluck(4)->all(), __('Unmarked') => $rows->pluck(5)->all()]),
                $this->chart(__('Check-ins per day'), 'line', $byDay->keys()->map(fn ($d) => CarbonImmutable::parse($d)->format('d M'))->all(), [__('Check-ins') => $byDay->values()->map(fn ($n) => (int) $n)->all()]),
            ],
            'tables' => [
                $this->table(__('By event'), [__('Event'), __('Starts'), __('Members'), __('Present'), __('Absent'), __('Unmarked'), __('Attendance')], $rows),
                $this->table(__('Check-ins by staff member'), [__('Staff member'), __('Check-ins')], $byStaff->map(fn ($r) => [$r->staff ?? __('Unknown'), (int) $r->total])),
            ],
        ];
    }
}
