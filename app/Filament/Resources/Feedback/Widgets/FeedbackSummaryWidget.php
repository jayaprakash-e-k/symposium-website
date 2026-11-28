<?php

namespace App\Filament\Resources\Feedback\Widgets;

use App\Models\Event;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Per-event feedback averages, computed in SQL (AVG/COUNT).
 */
class FeedbackSummaryWidget extends TableWidget
{
    protected static ?string $heading = 'Feedback by event';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();
        $ids = $user->managedEventIds();

        return $table
            ->query(fn (): Builder => Event::query()
                ->when($ids, fn (Builder $q, Collection $ids) => $q->whereKey($ids->all()))
                ->whereHas('feedback')
                ->withCount('feedback')
                ->withAvg('feedback', 'rating'))
            ->defaultSort('feedback_avg_rating', 'desc')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Event'),
                TextColumn::make('department')->placeholder('—'),
                TextColumn::make('feedback_count')->label('Responses')->sortable(),
                TextColumn::make('feedback_avg_rating')->label('Average rating')->numeric(decimalPlaces: 2)->sortable(),
            ]);
    }
}
