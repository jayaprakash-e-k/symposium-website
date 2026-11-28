<?php

namespace App\Filament\Resources\EventRegistrations;

use App\Enums\Attendance;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainRuleException;
use App\Filament\Concerns\ScopesToManagedEvents;
use App\Filament\Resources\EventRegistrations\Pages\ListEventRegistrations;
use App\Filament\Resources\EventRegistrations\Pages\ViewEventRegistration;
use App\Filament\Resources\EventRegistrations\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\PaperSubmissions\PaperSubmissionResource;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Filament\Support\DepartmentScope;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\PaperSubmission;
use App\Models\Payment;
use App\Models\RegistrationMember;
use App\Services\PaymentService;
use App\Services\PdfService;
use App\Support\CurrentUser;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class EventRegistrationResource extends Resource
{
    use ScopesToManagedEvents;

    protected static ?string $model = EventRegistration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Registrations';

    protected static ?string $modelLabel = 'registration';

    protected static ?string $pluralModelLabel = 'registrations';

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
        return static::getUrl('view', ['record' => $record]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registration')->icon(Heroicon::OutlinedClipboardDocumentCheck)->columns(4)->columnSpanFull()->schema([
                TextEntry::make('event.name')->label('Event')->weight('medium')
                    ->url(fn (EventRegistration $record): ?string => Gate::allows('update', $record->event) ? EventResource::getUrl('edit', ['record' => $record->event]) : null),
                TextEntry::make('team_name')->label('Team')->placeholder('Individual entry'),
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->label('Registered')->dateTime('d M Y, h:i A'),
                TextEntry::make('leader.code')->label('Leader ID')->copyable(),
                TextEntry::make('leader.user.name')->label('Leader'),
                TextEntry::make('leader.college')->label('College'),
                TextEntry::make('leader.user.phone')->label('Phone')->placeholder('—'),
                TextEntry::make('fee')->label('Event fee')
                    ->state(fn (EventRegistration $record): string => $record->event->fee === 0 ? 'Free' : Money::format($record->amountDue())),
                TextEntry::make('outstanding')->label('Outstanding')
                    ->state(fn (EventRegistration $record): string => Money::format(app(PaymentService::class)->outstanding($record)))
                    ->color(fn (EventRegistration $record): string => app(PaymentService::class)->outstanding($record) > 0 ? 'danger' : 'success'),
                TextEntry::make('result')->label('Result')->badge()->color('warning')->icon(Heroicon::OutlinedTrophy)
                    ->state(fn (EventRegistration $record): ?string => static::result($record)?->positionLabel())
                    ->visible(fn (EventRegistration $record): bool => static::result($record) !== null),
            ]),
            Section::make('Paper submission')->icon(Heroicon::OutlinedDocumentText)->columns(4)->columnSpanFull()
                ->visible(fn (EventRegistration $record): bool => $record->paperSubmission !== null && Gate::allows('view', $record->paperSubmission))
                ->schema([
                    TextEntry::make('paperSubmission.title')->label('Title')->columnSpan(2)
                        ->url(fn (EventRegistration $record): ?string => $record->paperSubmission ? PaperSubmissionResource::getUrl('view', ['record' => $record->paperSubmission]) : null),
                    TextEntry::make('paperSubmission.status')->label('Status')->badge(),
                    TextEntry::make('paperSubmission.created_at')->label('Submitted')->dateTime('d M Y, h:i A'),
                ])
                ->footerActions([
                    Action::make('downloadPaper')
                        ->label('Download file')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('gray')
                        ->visible(fn (EventRegistration $record): bool => filled($record->paperSubmission?->file_path) && Gate::allows('download', $record->paperSubmission))
                        ->action(function (EventRegistration $record): ?StreamedResponse {
                            $paper = $record->paperSubmission;
                            abort_if($paper === null, 404);
                            Gate::authorize('download', $paper);

                            return static::downloadPaper($paper);
                        }),
                    Action::make('selectionLetter')
                        ->label('Selection letter')
                        ->icon(Heroicon::OutlinedDocumentCheck)
                        ->color('gray')
                        ->visible(fn (EventRegistration $record): bool => $record->paperSubmission !== null && Gate::allows('selectionLetter', $record->paperSubmission))
                        ->action(function (EventRegistration $record, PdfService $pdf): StreamedResponse {
                            $paper = $record->paperSubmission;
                            abort_if($paper === null, 404);
                            Gate::authorize('selectionLetter', $paper);

                            return response()->streamDownload(fn () => print ($pdf->paperSelectionLetter($paper)->output()), PdfService::selectionLetterFilename($paper), ['Content-Type' => 'application/pdf']);
                        }),
                ]),
            Section::make('Payments')->icon(Heroicon::OutlinedBanknotes)->columnSpanFull()
                ->visible(fn (): bool => Gate::allows('viewAny', Payment::class))
                ->schema([
                    RepeatableEntry::make('payments')->hiddenLabel()->columns(5)->schema([
                        TextEntry::make('participant.code')->label('Paid by'),
                        TextEntry::make('amount')->formatStateUsing(fn (int $state): string => Money::format($state)),
                        TextEntry::make('method')->badge(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('paid_at')->dateTime('d M Y, h:i A')->placeholder('—'),
                    ])->placeholder('No payments recorded for this registration.'),
                ]),
        ]);
    }

    public static function downloadPaper(PaperSubmission $paper): ?StreamedResponse
    {
        $disk = Storage::disk('local');

        if (blank($paper->file_path) || ! $disk->exists($paper->file_path)) {
            Notification::make()->danger()->title('File not found')->send();

            return null;
        }

        $extension = pathinfo((string) $paper->original_name, PATHINFO_EXTENSION) ?: pathinfo($paper->file_path, PATHINFO_EXTENSION);

        return $disk->download($paper->file_path, Str::slug($paper->registration->leader->code.'-'.$paper->title).($extension ? '.'.$extension : ''));
    }

    public static function result(EventRegistration $record): ?EventResult
    {
        return EventResult::query()->where('event_registration_id', $record->getKey())->first();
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
            ->recordUrl(fn (EventRegistration $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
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
                    self::attendanceBulkAction('markPresent', 'Mark all members present', Attendance::Present),
                    self::attendanceBulkAction('markAbsent', 'Mark all members absent', Attendance::Absent),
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
                $allowed = $records->filter(fn (Model $r): bool => Gate::allows('update', $r));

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
                TextInput::make('amount')->prefix(fn (): string => Money::symbol())->numeric()->minValue(0)
                    ->default(app(PaymentService::class)->outstanding($record) / 100)->required(),
                TextInput::make('reference')->label('Receipt / reference no.')->maxLength(100),
            ])
            ->action(function (EventRegistration $record, array $data, PaymentService $payments): void {
                Gate::authorize('update', $record);
                Gate::authorize('create', Payment::class);

                try {
                    $payments->recordManual($record, CurrentUser::get(), PaymentMethod::from($data['method']), Money::toPaise($data['amount']), $data['reference'] ?? null);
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
            'view' => ViewEventRegistration::route('/{record}'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
        ];
    }
}
