<?php

namespace App\Filament\Resources\EventRegistrations;

use App\Enums\Attendance;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainRuleException;
use App\Filament\Concerns\ScopesToManagedEvents;
use App\Filament\Resources\EventRegistrations\Pages\ListEventRegistrations;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Filament\Support\DepartmentScope;
use App\Models\EventRegistration;
use App\Models\Payment;
use App\Models\RegistrationMember;
use App\Services\PaymentService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class EventRegistrationResource extends Resource
{
    use ScopesToManagedEvents;

    protected static ?string $model = EventRegistration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Registrations';

    public static function getGloballySearchableAttributes(): array
    {
        return ['team_name', 'leader.code', 'leader.user.name', 'event.name'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var EventRegistration $record */
        return $record->event->name.' · '.($record->team_name ?: $record->leader->user->name);
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var EventRegistration $record */
        return ['Leader' => $record->leader->code.' '.$record->leader->user->name, 'Status' => $record->status->getLabel()];
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('index', ['tableSearch' => $record->leader->code]);
    }

    public static function getEloquentQuery(): Builder
    {
        return static::scopeToManagedEvents(parent::getEloquentQuery())
            ->with(['event', 'leader.user', 'members.participant.user']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('event.name')->label('Event')->sortable()->searchable()->weight('medium'),
                TextColumn::make('leader.code')->label('Leader ID')->searchable(),
                TextColumn::make('leader.user.name')->label('Leader')->searchable(),
                TextColumn::make('team_name')->label('Team')->placeholder('—')->searchable(),
                TextColumn::make('members_count')->counts('members')->label('Members'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Registered')->dateTime('d M Y, h:i A')->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_id')->label('Event')
                    ->relationship('event', 'name', fn (Builder $query) => ParticipantResource::scopeEventOptions($query))
                    ->searchable()->preload(),
                SelectFilter::make('status')->options(RegistrationStatus::class),
                DepartmentScope::filter('event'),
            ])
            ->recordActions([
                ActionGroup::make([
                    static::recordEventFeeAction(),
                    DeleteAction::make()->label('Cancel registration')->icon(Heroicon::OutlinedXCircle)
                        ->modalHeading('Cancel this registration?')
                        ->modalDescription('All team members are removed from the event. Payments already made are kept.')
                        ->modalSubmitActionLabel('Cancel registration'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedTicket)
            ->emptyStateHeading('No registrations yet')
            ->emptyStateDescription('Registrations appear when participants sign up for events, or when you register them on-spot.')
            ->toolbarActions([
                BulkActionGroup::make([
                    static::attendanceBulkAction('markPresent', 'Mark all members present', Attendance::Present),
                    static::attendanceBulkAction('markAbsent', 'Mark all members absent', Attendance::Absent),
                ]),
            ]);
    }

    private static function attendanceBulkAction(string $name, string $label, Attendance $attendance): BulkAction
    {
        return BulkAction::make($name)
            ->label($label)
            ->icon($attendance === Attendance::Present ? 'heroicon-o-check' : 'heroicon-o-x-mark')
            ->color($attendance === Attendance::Present ? 'success' : 'danger')
            ->action(function (Collection $records) use ($attendance): void {
                $allowed = $records->filter(fn (EventRegistration $r): bool => Gate::allows('update', $r));

                RegistrationMember::query()
                    ->whereIn('event_registration_id', $allowed->modelKeys())
                    ->update(['attendance' => $attendance->value]);

                Notification::make()->success()->title('Attendance updated for '.$allowed->count().' registration(s)')->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function recordEventFeeAction(): Action
    {
        return Action::make('recordEventFee')
            ->label('Record fee')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (EventRegistration $record): bool => Gate::allows('create', Payment::class)
                && Gate::allows('update', $record)
                && app(PaymentService::class)->outstanding($record) > 0)
            ->schema(fn (EventRegistration $record): array => [
                Select::make('method')->options([
                    PaymentMethod::Onspot->value => PaymentMethod::Onspot->getLabel(),
                    PaymentMethod::Waived->value => PaymentMethod::Waived->getLabel(),
                ])->default(PaymentMethod::Onspot->value)->required(),
                TextInput::make('amount')->prefix('₹')->numeric()->minValue(0)
                    ->default(app(PaymentService::class)->outstanding($record) / 100)->required(),
                TextInput::make('reference')->label('Receipt / reference no.')->maxLength(100),
            ])
            ->action(function (EventRegistration $record, array $data, PaymentService $payments): void {
                Gate::authorize('update', $record);
                Gate::authorize('create', Payment::class);

                try {
                    $payments->recordManual($record, auth()->user(), PaymentMethod::from($data['method']), Money::toPaise($data['amount']), $data['reference'] ?? null);
                } catch (DomainRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Payment recorded')->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEventRegistrations::route('/'),
        ];
    }
}
