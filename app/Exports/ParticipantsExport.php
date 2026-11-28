<?php

namespace App\Exports;

use App\Models\Participant;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

class ParticipantsExport extends SpreadsheetExport implements FromQuery
{
    /**
     * @param  Builder<Participant>  $query  Already filtered and scoped (e.g. the admin table query).
     */
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query->with('user');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['ID', 'Name', 'Email', 'Phone', 'College', 'Department', 'Degree', 'Year', 'Roll no', 'Fee paid', 'Registered at'];
    }

    /**
     * @param  Participant  $record
     * @return array<int, mixed>
     */
    protected function row(mixed $record): array
    {
        return [
            $record->code, $record->user->name, $record->user->email, $record->user->phone, $record->college, $record->department,
            $record->degree, $record->year_of_study, $record->college_roll_no, $record->fee_paid_at !== null, $record->created_at,
        ];
    }

    protected function dateColumns(): array
    {
        return [10];
    }
}
