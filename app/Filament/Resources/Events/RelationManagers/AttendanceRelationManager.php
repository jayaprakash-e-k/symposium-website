<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Enums\Attendance;
use App\Models\RegistrationMember;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class AttendanceRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Attendance';

    public function table(Table $table): Table
    {
        $canManage = fn (): bool => Gate::allows('update', $this->getOwnerRecord());

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['participant.user', 'registration']))
            ->columns([
                TextColumn::make('participant.code')->label('ID')->searchable(),
                TextColumn::make('participant.user.name')->label('Name')->searchable(),
                TextColumn::make('participant.college')->label('College')->toggleable(),
                TextColumn::make('registration.team_name')->label('Team')->placeholder('—'),
                SelectColumn::make('attendance')
                    ->options(Attendance::class)
                    ->placeholder('Not marked')
                    ->disabled(fn (): bool => ! $canManage()),
            ])
            ->filters([
                SelectFilter::make('attendance')->options(Attendance::class),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markPresent')->label('Mark present')->icon('heroicon-o-check')
                        ->authorize($canManage)
                        ->action(fn (Collection $records) => $this->mark($records, Attendance::Present)),
                    BulkAction::make('markAbsent')->label('Mark absent')->icon('heroicon-o-x-mark')->color('danger')
                        ->authorize($canManage)
                        ->action(fn (Collection $records) => $this->mark($records, Attendance::Absent)),
                ]),
            ]);
    }

    /**
     * @param  Collection<int, RegistrationMember>  $records
     */
    private function mark(Collection $records, Attendance $attendance): void
    {
        Gate::authorize('update', $this->getOwnerRecord());

        RegistrationMember::query()
            ->whereKey($records->modelKeys())
            ->where('event_id', $this->getOwnerRecord()->getKey())
            ->update(['attendance' => $attendance->value]);
    }
}
