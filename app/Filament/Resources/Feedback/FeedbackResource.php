<?php

namespace App\Filament\Resources\Feedback;

use App\Filament\Concerns\ScopesToManagedEvents;
use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Feedback;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FeedbackResource extends Resource
{
    use ScopesToManagedEvents;

    protected static ?string $model = Feedback::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Feedback';

    protected static ?string $pluralModelLabel = 'feedback';

    public static function getEloquentQuery(): Builder
    {
        return static::scopeToManagedEvents(parent::getEloquentQuery())->with(['event', 'participant.user']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultGroup('event.name')
            ->groups([Group::make('event.name')->label('Event')->collapsible()])
            ->columns([
                TextColumn::make('event.name')->label('Event')->sortable(),
                TextColumn::make('participant.code')->label('ID'),
                TextColumn::make('participant.user.name')->label('Participant')->searchable(),
                TextColumn::make('rating')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->summarize([
                        Average::make()->label('Average')->numeric(decimalPlaces: 2),
                        Count::make()->label('Responses'),
                    ]),
                TextColumn::make('comments')->wrap()->limit(120)->placeholder('—'),
                TextColumn::make('created_at')->label('Submitted')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_id')->label('Event')
                    ->relationship('event', 'name', fn (Builder $query) => ParticipantResource::scopeEventOptions($query)),
                SelectFilter::make('rating')->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1']),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedback::route('/'),
        ];
    }
}
