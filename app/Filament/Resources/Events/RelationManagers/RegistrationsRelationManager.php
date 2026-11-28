<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Registrations';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['leader.user', 'members.participant.user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('leader.code')->label('Leader ID')->searchable(),
                TextColumn::make('leader.user.name')->label('Leader')->searchable(),
                TextColumn::make('team_name')->placeholder('—'),
                TextColumn::make('members')
                    ->label('Members')
                    ->formatStateUsing(fn ($state, EventRegistration $record): string => $record->members
                        ->map(fn ($m) => $m->participant->user->name.' ('.$m->participant->code.')')->implode(', ')),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->dateTime('d M Y, h:i A')->label('Registered')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(RegistrationStatus::class),
            ]);
    }
}
