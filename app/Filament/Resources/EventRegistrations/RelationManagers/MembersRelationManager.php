<?php

namespace App\Filament\Resources\EventRegistrations\RelationManagers;

use App\Enums\Attendance;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Team members of one registration, with attendance editable by staff who manage the event.
 */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Members';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedUsers;

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord);
    }

    public function table(Table $table): Table
    {
        /** @var EventRegistration $registration */
        $registration = $this->getOwnerRecord();
        $canManage = fn (): bool => Gate::allows('update', $registration) && (bool) auth()->user()?->can('registrations.update');

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('participant.user'))
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('participant.code')->label('ID')->copyable()->weight('medium')
                    ->url(fn (RegistrationMember $record): ?string => Gate::allows('view', $record->participant) ? ParticipantResource::getUrl('view', ['record' => $record->participant]) : null),
                TextColumn::make('participant.user.name')->label('Name')
                    ->description(fn (RegistrationMember $record): ?string => $record->participant_id === $registration->leader_id ? 'Team leader' : null),
                TextColumn::make('participant.college')->label('College')->wrap(),
                TextColumn::make('participant.user.email')->label('Email')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('participant.user.phone')->label('Phone')->toggleable(isToggledHiddenByDefault: true),
                SelectColumn::make('attendance')
                    ->options(Attendance::class)
                    ->placeholder('Not marked')
                    ->disabled(fn (): bool => ! $canManage())
                    ->beforeStateUpdated(function () use ($registration): void {
                        Gate::authorize('update', $registration);
                        abort_unless(auth()->user()?->can('registrations.update') === true, 403);
                    }),
            ]);
    }
}
