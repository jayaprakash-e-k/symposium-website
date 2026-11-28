<?php

namespace App\Filament\Resources\Participants;

use App\Actions\Fortify\ProfileOptions;
use App\Enums\ParticipantSource;
use App\Enums\PaymentMethod;
use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Participants\Pages\EditParticipant;
use App\Filament\Resources\Participants\Pages\ListParticipants;
use App\Filament\Resources\Participants\Pages\ViewParticipant;
use App\Filament\Support\DepartmentScope;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use App\Settings\RegionalSettings;
use App\Support\CurrentUser;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use UnitEnum;

class ParticipantResource extends Resource
{
    protected static ?string $model = Participant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'user.name', 'user.email', 'user.phone', 'college'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var Participant $record */
        return $record->user->name.' · '.$record->code;
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Participant $record */
        return ['College' => $record->college, 'Email' => $record->user->email];
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();
        $ids = $user?->managedEventIds();

        return parent::getEloquentQuery()
            ->with('user')
            ->when($user === null, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($ids, fn (Builder $q, SupportCollection $ids) => $q->whereHas('memberships', fn (Builder $m) => $m->whereIn('event_id', $ids->all())));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Group::make()->relationship('user')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('email')->email()->required()->maxLength(150)
                    ->unique(table: 'users', column: 'email', ignoreRecord: true),
                TextInput::make('phone')->tel()->maxLength(20)->regex(fn (): string => app(RegionalSettings::class)->phoneFormat()->pattern()),
            ]),
            Section::make('Academic details')->columns(2)->columnSpanFull()->schema(static::academicFields()),
        ]);
    }

    /**
     * @return array<int, Field>
     */
    public static function academicFields(): array
    {
        return [
            TextInput::make('college')->required()->maxLength(200),
            TextInput::make('department')->required()->maxLength(150),
            Select::make('degree')->options(app(ProfileOptions::class)->degreeOptions())->required()
                ->rule(Rule::in(app(ProfileOptions::class)->degrees())),
            Select::make('year_of_study')->options(app(ProfileOptions::class)->yearOptions())->required()
                ->rule(Rule::in(app(ProfileOptions::class)->years())),
            TextInput::make('college_roll_no')->maxLength(50),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Participant')->columns(3)->schema([
                TextEntry::make('code')->label('ID')->copyable(),
                TextEntry::make('user.name')->label('Name'),
                TextEntry::make('user.email')->label('Email')->copyable(),
                TextEntry::make('user.phone')->label('Phone')->placeholder('—'),
                TextEntry::make('college'),
                TextEntry::make('department'),
                TextEntry::make('degree'),
                TextEntry::make('year_of_study')->label('Year'),
                TextEntry::make('college_roll_no')->label('Roll no.')->placeholder('—'),
                TextEntry::make('source')->badge(),
                TextEntry::make('user.email_verified_at')->label('Email verified')->dateTime('d M Y, h:i A')->placeholder('Not verified'),
                TextEntry::make('fee_paid_at')->label('Registration fee')->dateTime('d M Y, h:i A')->placeholder('Not paid'),
            ]),
            Section::make('Events')->schema([
                RepeatableEntry::make('memberships')->hiddenLabel()->columns(4)
                    ->state(fn (Participant $record): Collection => $record->memberships()->with(['event', 'registration'])->get())
                    ->schema([
                        TextEntry::make('event.name')->label('Event'),
                        TextEntry::make('registration.team_name')->label('Team')->placeholder('—'),
                        TextEntry::make('registration.status')->label('Status')->badge(),
                        TextEntry::make('attendance')->badge()->placeholder('Not marked'),
                    ])->placeholder('Not registered for any event.'),
            ]),
            Section::make('Payments')->schema([
                RepeatableEntry::make('payments')->hiddenLabel()->columns(5)
                    ->state(fn (Participant $record): Collection => auth()->user() instanceof User
                        ? $record->payments()->managedBy(auth()->user())->latest()->get()
                        : new Collection)
                    ->schema([
                        TextEntry::make('purpose')->badge(),
                        TextEntry::make('amount')->formatStateUsing(fn (int $state): string => Money::format($state)),
                        TextEntry::make('method')->badge(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('paid_at')->dateTime('d M Y, h:i A')->placeholder('—'),
                    ])->placeholder('No payments.'),
            ])->visible(fn (): bool => Gate::allows('viewAny', Payment::class)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('ID')->searchable()->sortable()->copyable(),
                TextColumn::make('user.name')->label('Name')->searchable()->sortable()
                    ->description(fn (Participant $record): string => $record->college),
                TextColumn::make('user.email')->label('Email')->searchable()->toggleable(),
                TextColumn::make('user.phone')->label('Phone')->searchable()->toggleable(),
                TextColumn::make('college')->searchable()->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('department')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('year_of_study')->label('Year')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('user.email_verified_at')->label('Verified')->boolean(),
                IconColumn::make('fee_paid_at')->label('Fee paid')->boolean()
                    ->state(fn (Participant $record): bool => $record->fee_paid_at !== null)
                    ->tooltip(fn (Participant $record): string => $record->fee_paid_at !== null ? 'Paid' : 'Not paid'),
                TextColumn::make('source')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Registered')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('fee_paid_at')->label('Fee paid')->nullable(),
                DepartmentScope::filter('memberships.event'),
                TernaryFilter::make('verified')->label('Email verified')
                    ->queries(
                        true: fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->whereNotNull('email_verified_at')),
                        false: fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->whereNull('email_verified_at')),
                    ),
                SelectFilter::make('source')->options(ParticipantSource::class),
                SelectFilter::make('event')->label('Event')
                    ->relationship('events', 'name', fn (Builder $query) => static::scopeEventOptions($query))
                    ->searchable()->preload(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    static::recordPaymentAction(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->emptyStateHeading('No participants yet')
            ->emptyStateDescription('Participants appear here when they register on the website, are added on-spot, or are imported from CSV.');
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    public static function scopeEventOptions(Builder $query): Builder
    {
        $ids = auth()->user()?->managedEventIds();

        return $ids === null ? $query : $query->whereKey($ids->all());
    }

    public static function recordPaymentAction(): Action
    {
        return Action::make('recordFee')
            ->label('Record fee')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Participant $record): bool => Gate::allows('create', Payment::class)
                && app(PaymentService::class)->outstanding($record) > 0)
            ->schema(fn (Participant $record): array => [
                Select::make('method')->options([
                    PaymentMethod::Onspot->value => PaymentMethod::Onspot->getLabel(),
                    PaymentMethod::Waived->value => PaymentMethod::Waived->getLabel(),
                ])->default(PaymentMethod::Onspot->value)->required(),
                TextInput::make('amount')->prefix(fn (): string => Money::symbol())->numeric()->minValue(0)
                    ->default(app(PaymentService::class)->outstanding($record) / 100)->required(),
                TextInput::make('reference')->label('Receipt / reference no.')->maxLength(100),
            ])
            ->action(function (Participant $record, array $data, PaymentService $payments): void {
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
            'index' => ListParticipants::route('/'),
            'view' => ViewParticipant::route('/{record}'),
            'edit' => EditParticipant::route('/{record}/edit'),
        ];
    }
}
