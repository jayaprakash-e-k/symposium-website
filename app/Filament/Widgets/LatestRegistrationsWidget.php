<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\EventRegistrations\EventRegistrationResource;
use App\Models\EventRegistration;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LatestRegistrationsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Latest registrations';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('registrations.view');
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();
        $ids = $user->managedEventIds();

        return $table
            ->query(fn (): Builder => EventRegistration::query()
                ->with(['event', 'leader.user'])
                ->withCount('members')
                ->when($ids, fn (Builder $q, Collection $ids) => $q->whereIn('event_id', $ids->all()))
                ->latest())
            ->paginated([8])
            ->columns([
                TextColumn::make('leader.user.name')->label('Participant')->weight('medium')
                    ->description(fn (EventRegistration $record): string => $record->leader->code.' · '.$record->leader->college),
                TextColumn::make('event.name')->label('Event'),
                TextColumn::make('team_name')->label('Team')->placeholder('Individual')
                    ->description(fn (EventRegistration $record): ?string => $record->members_count > 1 ? $record->members_count.' members' : null),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('When')->since()->alignEnd(),
            ])
            ->headerActions([
                Action::make('viewAll')->label('View all')->link()->icon(Heroicon::OutlinedArrowRight)->iconPosition('after')
                    ->url(EventRegistrationResource::getUrl('index')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedTicket)
            ->emptyStateHeading('No registrations yet')
            ->emptyStateDescription('New event registrations will appear here as they come in.');
    }
}
