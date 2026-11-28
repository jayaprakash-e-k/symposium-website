<?php

namespace App\Filament\Resources\Events;

use App\Actions\DeclareResults;
use App\Enums\CertificateType;
use App\Enums\EventCategory;
use App\Enums\FeeMode;
use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\RelationManagers\AttendanceRelationManager;
use App\Filament\Resources\Events\RelationManagers\RegistrationsRelationManager;
use App\Filament\Resources\IssuedCertificates\IssuedCertificateResource;
use App\Filament\Support\DepartmentScope;
use App\Models\CertificateTemplate;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();
        $ids = $user?->managedEventIds();

        return parent::getEloquentQuery()
            ->when($user === null, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($ids, fn (Builder $q, Collection $ids) => $q->whereKey($ids->all()));
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'venue', 'department'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Event $record */
        return array_filter([
            'When' => $record->starts_at?->format('d M, h:i A'),
            'Venue' => $record->venue,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        $can = fn (string $permission): bool => (bool) auth()->user()?->can($permission);

        return $schema->components([
            Section::make('Event details')
                ->description('What participants see on the event page.')
                ->icon(Heroicon::OutlinedInformationCircle)
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')->required()->maxLength(150)->placeholder('e.g. Paper Presentation'),
                    Select::make('category')->options(EventCategory::class)->required()->native(false),
                    Select::make('department_id')
                        ->label('Department')
                        ->options(fn (): array => DepartmentScope::options())
                        ->native(false)
                        ->searchable()
                        ->visible(fn (): bool => DepartmentResource::isMultiDepartment())
                        ->required(fn (): bool => DepartmentResource::isMultiDepartment())
                        ->in(fn (): array => array_keys(DepartmentScope::options()))
                        ->helperText('Department admins manage every event of their department.'),
                    TextInput::make('department')->label('Organising department (label)')->maxLength(150)->placeholder('e.g. CSE')
                        ->hidden(fn (): bool => DepartmentResource::isMultiDepartment()),
                    TextInput::make('venue')->maxLength(150)->placeholder('e.g. Seminar Hall 1'),
                    DateTimePicker::make('starts_at')->label('Starts at')->seconds(false)->native(false)->required(),
                    DateTimePicker::make('ends_at')->label('Ends at')->seconds(false)->native(false)->after('starts_at'),
                    Textarea::make('description')->rows(4)->columnSpanFull()->maxLength(5000)->helperText('Plain text. Line breaks are kept.'),
                    Textarea::make('rules')->rows(5)->columnSpanFull()->maxLength(10000)->helperText('One rule per line works best.'),
                ]),
            Section::make('Participation')
                ->description('Team size, capacity and what participants can submit.')
                ->icon(Heroicon::OutlinedUserGroup)
                ->columns(3)->columnSpanFull()->schema([
                    Toggle::make('is_team')->label('Team event')->live()->inline(false),
                    TextInput::make('min_team_size')->label('Min team size')->numeric()->integer()->minValue(1)->maxValue(20)->default(1)
                        ->visible(fn (Get $get): bool => (bool) $get('is_team'))->required(),
                    TextInput::make('max_team_size')->label('Max team size')->numeric()->integer()->minValue(1)->maxValue(20)->default(3)
                        ->gte('min_team_size')->visible(fn (Get $get): bool => (bool) $get('is_team'))->required(),
                    TextInput::make('capacity')->numeric()->integer()->minValue(1)->helperText('Maximum teams/participants. Empty = unlimited.'),
                    Toggle::make('accepts_papers')->label('Accepts paper submissions')->inline(false)
                        ->helperText('Teams can upload a paper and abstract.'),
                ]),
            Section::make('Fees & visibility')
                ->description('Changing fees or publishing needs extra permissions.')
                ->icon(Heroicon::OutlinedEye)
                ->columns(3)->columnSpanFull()->schema([
                    TextInput::make('fee')->label('Fee')->prefix(fn (): string => Money::symbol())->numeric()->minValue(0)->maxValue(100000)->default(0)
                        ->formatStateUsing(fn ($state): float => ((int) $state) / 100)
                        ->dehydrateStateUsing(fn ($state): int => Money::toPaise($state))
                        ->helperText('0 = free')
                        ->disabled(fn (): bool => ! $can('events.update_fees')),
                    Select::make('fee_mode')->options(FeeMode::class)->default(FeeMode::PerTeam)->required()->native(false)
                        ->disabled(fn (): bool => ! $can('events.update_fees')),
                    TextInput::make('sort_order')->label('Display order')->numeric()->integer()->default(0),
                    Toggle::make('is_published')->label('Published')->default(true)->inline(false)
                        ->disabled(fn (): bool => ! $can('events.publish')),
                    Toggle::make('registration_open')->label('Registrations open')->default(true)->inline(false)
                        ->disabled(fn (): bool => ! $can('events.publish')),
                    Select::make('coordinators')
                        ->relationship('coordinators', 'id', fn (Builder $query) => $query->with('user'))
                        ->getOptionLabelFromRecordUsing(fn (Coordinator $record): string => $record->user->name.' ('.$record->position->getLabel().')')
                        ->multiple()
                        ->preload()
                        ->columnSpanFull()
                        ->helperText('Coordinators without “All events” access only see the events assigned here.')
                        ->visible(fn (): bool => $can('events.assign_coordinators')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight(FontWeight::Medium)
                    ->description(fn (Event $record): ?string => $record->venue),
                TextColumn::make('category')->badge(),
                TextColumn::make('starts_at')->label('When')->dateTime('d M, h:i A')->sortable(),
                TextColumn::make('fee')->formatStateUsing(fn (int $state): string => $state === 0 ? 'Free' : Money::format($state))->sortable()->alignEnd(),
                TextColumn::make('registrations_count')->counts('registrations')->label('Entries')->sortable()->alignEnd(),
                IconColumn::make('is_team')->boolean()->label('Team')->toggleable(),
                IconColumn::make('registration_open')->boolean()->label('Open'),
                IconColumn::make('is_published')->boolean()->label('Published')->toggleable(),
                TextColumn::make('departmentRecord.short_name')->label('Department')->badge()->color('gray')
                    ->visible(fn (): bool => DepartmentResource::isMultiDepartment())->sortable(),
                TextColumn::make('department')->toggleable(isToggledHiddenByDefault: true)
                    ->hidden(fn (): bool => DepartmentResource::isMultiDepartment()),
            ])
            ->filters([
                DepartmentScope::filter(null),
                SelectFilter::make('category')->options(EventCategory::class),
                TernaryFilter::make('registration_open')->label('Registrations open'),
                TernaryFilter::make('is_team')->label('Team event'),
                TernaryFilter::make('accepts_papers')->label('Accepts papers'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    static::declareResultsAction(),
                    ActionGroup::make([
                        IssuedCertificateResource::generateAction(fn (Event $record): Event => $record),
                        IssuedCertificateResource::archiveAction(fn (Event $record): Event => $record),
                        static::certificateTemplatesAction(),
                    ])->dropdown(false),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Create the first event to open registrations.')
            ->emptyStateActions([
                CreateAction::make()->label('New event'),
            ]);
    }

    /**
     * Pick which certificate template this event uses for each type (blank = default).
     */
    public static function certificateTemplatesAction(): Action
    {
        $types = [CertificateType::Participation, CertificateType::Winner, CertificateType::Coordinator];

        return Action::make('certificateTemplates')
            ->label('Certificate templates')
            ->icon(Heroicon::OutlinedSwatch)
            ->visible(fn (Event $record): bool => (bool) auth()->user()?->can('certificates.templates') && Gate::allows('update', $record))
            ->modalDescription('Leave a type empty to use the department or site default.')
            ->fillForm(fn (Event $record): array => DB::table('event_certificate_templates')
                ->where('event_id', $record->getKey())
                ->pluck('certificate_template_id', 'type')
                ->all())
            ->schema(collect($types)->map(fn (CertificateType $type) => Select::make($type->value)
                ->label($type->getLabel())
                ->options(fn (): array => CertificateTemplate::query()->active()->where('type', $type->value)->orderBy('name')->pluck('name', 'id')->all())
                ->placeholder('Default'))->all())
            ->action(function (Event $record, array $data) use ($types): void {
                Gate::authorize('update', $record);

                foreach ($types as $type) {
                    $id = $data[$type->value] ?? null;
                    $template = filled($id) ? CertificateTemplate::query()->active()->where('type', $type->value)->whereKey($id)->firstOrFail() : null;
                    CertificateTemplate::assignToEvent($record, $type, $template);
                }

                Notification::make()->success()->title('Certificate templates saved')->send();
            });
    }

    public static function declareResultsAction(): Action
    {
        return Action::make('declareResults')
            ->label('Declare results')
            ->icon(Heroicon::OutlinedTrophy)
            ->modalHeading(fn (Event $record): string => 'Results – '.$record->name)
            ->modalDescription('Pick the winning registrations. Winners can be e-mailed their certificate.')
            ->modalSubmitActionLabel('Save results')
            ->color('warning')
            ->visible(fn (Event $record): bool => Gate::allows('manageResults', $record))
            ->fillForm(fn (Event $record): array => $record->results()->pluck('event_registration_id', 'position')
                ->mapWithKeys(fn ($id, $position) => ['position_'.$position => $id])->all())
            ->schema(fn (Event $record): array => [
                Grid::make(1)->schema(collect([1 => 'First place', 2 => 'Second place', 3 => 'Third place'])
                    ->map(fn (string $label, int $position) => Select::make('position_'.$position)
                        ->label($label)
                        ->options(fn (): array => static::registrationOptions($record))
                        ->searchable())
                    ->values()->all()),
                Toggle::make('notify')->label('E-mail the winners')->default(true),
            ])
            ->action(function (Event $record, array $data, DeclareResults $declareResults): void {
                Gate::authorize('manageResults', $record);

                try {
                    $declareResults->handle($record, [
                        1 => $data['position_1'] ?? null,
                        2 => $data['position_2'] ?? null,
                        3 => $data['position_3'] ?? null,
                    ], (bool) ($data['notify'] ?? false));
                } catch (DomainRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Results saved')->send();
            });
    }

    /**
     * @return array<int, string>
     */
    public static function registrationOptions(Event $event): array
    {
        return $event->registrations()
            ->with('leader.user')
            ->get()
            ->mapWithKeys(fn (EventRegistration $registration): array => [
                $registration->id => trim(($registration->team_name ? $registration->team_name.' – ' : '').$registration->leader->user->name.' ('.$registration->leader->code.')'),
            ])
            ->all();
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
            AttendanceRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }
}
