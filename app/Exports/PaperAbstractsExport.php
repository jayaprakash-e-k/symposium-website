<?php

namespace App\Exports;

use App\Models\PaperSubmission;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

class PaperAbstractsExport extends SpreadsheetExport implements FromQuery
{
    /**
     * @param  Builder<PaperSubmission>  $query
     */
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query->with(['event', 'registration.leader.user', 'registration.members.participant.user']);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Event', 'Title', 'Abstract', 'Leader ID', 'Leader', 'Members', 'College', 'Status', 'Submitted at'];
    }

    /**
     * @param  PaperSubmission  $record
     * @return array<int, mixed>
     */
    protected function row(mixed $record): array
    {
        return [
            $record->event->name,
            $record->title,
            $record->abstract,
            $record->registration->leader->code,
            $record->registration->leader->user->name,
            $record->registration->members->map(fn ($m) => $m->participant->code.' '.$m->participant->user->name)->implode('; '),
            $record->registration->leader->college,
            $record->status,
            $record->created_at,
        ];
    }

    protected function dateColumns(): array
    {
        return [8];
    }
}
