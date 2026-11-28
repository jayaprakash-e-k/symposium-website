<?php

namespace App\Filament\Pages;

use App\Actions\DeclareResults;
use App\Enums\EventCategory;
use App\Filament\Pages\Reports\ResultsLeaderboard;
use App\Filament\Resources\EventRegistrations\EventRegistrationResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\IssuedCertificates\IssuedCertificateResource;
use App\Filament\Support\DepartmentScope;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * One place to declare podium places for every event the staff member manages and to tell the winners.
 */
class Results extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.results';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Results';

    protected static ?string $slug = 'results';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('events.declare_results');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = static::eventsQuery()
            ->where('starts_at', '<', now())
            ->whereDoesntHave('results')
            ->whereHas('registrations')
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Events that have started but have no results yet';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function getSubheading(): ?string
    {
        return 'Declare 1st, 2nd and 3rd place for each event and e-mail the winners their certificates.';
    }

    /**
     * Events the signed-in user manages.
     *
     * @return Builder<Event>
     */
    public static function eventsQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return Event::query()->whereRaw('1 = 0');
        }

        $ids = $user->managedEventIds();

        return Event::query()->when($ids, fn (Builder $q, Collection $ids) => $q->whereIn('events.id', $ids->all()));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('leaderboard')
                ->label('Results & leaderboard report')
                ->icon(Heroicon::OutlinedChartBar)
                ->color('gray')
                ->visible(fn (): bool => ResultsLeaderboard::canAccess())
                ->url(fn (): string => ResultsLeaderboard::getUrl()),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => static::eventsQuery()
                ->withCount(['registrations', 'results', 'results as unnotified_count' => fn (Builder $q) => $q->whereNull('notified_at')])
                ->with(['results' => fn ($q) => $q->orderBy('position'), 'results.registration.leader.user']))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('name')->label('Event')->searchable()->sortable()->weight('medium')
                    ->description(fn (Event $record): ?string => $record->starts_at?->format('d M, h:i A')),
                TextColumn::make('category')->badge()->toggleable(),
                TextColumn::make('registrations_count')->label('Entries')->numeric()->alignEnd()->sortable(),
                TextColumn::make('status')->label('Results')->badge()
                    ->state(fn (Event $record): string => $record->results_count > 0 ? 'Declared' : 'Not declared')
                    ->color(fn (string $state): string => $state === 'Declared' ? 'success' : 'gray'),
                TextColumn::make('winners')->label('Podium')->html()->wrap()
                    ->state(fn (Event $record): HtmlString => $this->podium($record)),
                TextColumn::make('notified')->label('Winners e-mailed')->badge()
                    ->state(fn (Event $record): ?string => match (true) {
                        $record->results_count === 0 => null,
                        $record->unnotified_count === 0 => 'Notified',
                        $record->unnotified_count === $record->results_count => 'Not yet',
                        default => 'Partly',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'Notified' => 'success',
                        'Partly' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('declared')->label('Results declared')
                    ->queries(
                        true: fn (Builder $q) => $q->whereHas('results'),
                        false: fn (Builder $q) => $q->whereDoesntHave('results'),
                    ),
                SelectFilter::make('category')->options(EventCategory::class),
                DepartmentScope::filter(null),
            ])
            ->recordActions([
                EventResource::declareResultsAction()->button()->size('sm')
                    ->label(fn (Event $record): string => $record->results_count > 0 ? 'Edit results' : 'Declare'),
                ActionGroup::make([
                    $this->notifyAction(),
                    IssuedCertificateResource::generateAction(fn (Event $record): Event => $record),
                    IssuedCertificateResource::archiveAction(fn (Event $record): Event => $record),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateHeading('No events to show')
            ->emptyStateDescription('Events you manage appear here once they are created.');
    }

    private function notifyAction(): Action
    {
        return Action::make('notifyWinners')
            ->label(fn (Event $record): string => $record->unnotified_count === 0 ? 'Re-send winner e-mails' : 'E-mail the winners')
            ->icon(Heroicon::OutlinedEnvelope)
            ->requiresConfirmation()
            ->modalHeading(fn (Event $record): string => 'E-mail the winners of '.$record->name.'?')
            ->modalDescription('Every member of each placed team receives the result e-mail with their certificate link.')
            ->modalSubmitActionLabel('Send')
            ->visible(fn (Event $record): bool => $record->results_count > 0 && Gate::allows('manageResults', $record))
            ->action(function (Event $record, DeclareResults $declareResults): void {
                Gate::authorize('manageResults', $record);
                $declareResults->notify($record);

                Notification::make()->success()->title('Winners e-mailed')->send();
            });
    }

    private function podium(Event $event): HtmlString
    {
        if ($event->results->isEmpty()) {
            return new HtmlString('<span class="text-gray-400">—</span>');
        }

        $medals = [1 => '🥇', 2 => '🥈', 3 => '🥉'];

        return new HtmlString($event->results->map(function (EventResult $result) use ($medals): string {
            $registration = $result->registration;
            $label = e($registration->label().' ('.$registration->leader->code.')');
            $url = Gate::allows('view', $registration) ? EventRegistrationResource::getUrl('view', ['record' => $registration]) : null;

            return '<div class="text-sm">'.($medals[$result->position] ?? e((string) $result->position)).' '
                .($url ? '<a href="'.e($url).'" class="hover:underline">'.$label.'</a>' : $label).'</div>';
        })->implode(''));
    }
}
