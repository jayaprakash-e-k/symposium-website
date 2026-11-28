<?php

namespace App\Exports;

use App\Models\EventRegistration;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

/**
 * One row per team member, so attendance sheets can be filtered by event or college.
 */
class EventRegistrationsExport extends SpreadsheetExport implements FromQuery
{
    /**
     * @param  Builder<EventRegistration>  $query
     */
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query->with(['event', 'members.participant.user']);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Event', 'Registration', 'Team', 'ID', 'Name', 'Email', 'Phone', 'College', 'Leader', 'Status', 'Attendance'];
    }

    /**
     * @param  EventRegistration  $record
     * @return list<array<int, mixed>>
     */
    protected function row(mixed $record): array
    {
        return array_values($record->members->map(fn ($member): array => [
            $record->event->name,
            $record->getKey(),
            $record->team_name,
            $member->participant->code,
            $member->participant->user->name,
            $member->participant->user->email,
            $member->participant->user->phone,
            $member->participant->college,
            $member->participant_id === $record->leader_id,
            $record->status,
            $member->attendance,
        ])->all());
    }
}
