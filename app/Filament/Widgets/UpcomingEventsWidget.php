<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UpcomingEventsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Upcoming events';

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('events.view');
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();
        $ids = $user->managedEventIds();

        return $table
            ->query(fn (): Builder => Event::query()
                ->when($ids, fn (Builder $q, Collection $ids) => $q->whereKey($ids->all()))
                ->where('starts_at', '>=', now()->startOfDay())
                ->withCount('registrations')
                ->orderBy('starts_at'))
            ->paginated([5])
            ->columns([
                TextColumn::make('name')->weight('medium')
                    ->description(fn (Event $record): string => $record->starts_at?->format('D, d M · h:i A') ?? ''),
                TextColumn::make('registrations_count')->label('Entries')->alignEnd()->badge()->color('gray'),
            ])
            ->recordUrl(fn (Event $record): ?string => $user->can('update', $record) ? EventResource::getUrl('edit', ['record' => $record]) : null)
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('Nothing scheduled')
            ->emptyStateDescription('Upcoming events will show here.');
    }
}
