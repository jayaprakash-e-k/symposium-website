<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\User;
use App\Providers\AuditServiceProvider;
use App\Support\AuditLogger;
use App\Support\AuditSubjects;
use App\Support\FormData;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Read-only audit log (spatie/laravel-activitylog).
 */
class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'audit-log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Users & access';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Audit log';

    protected static ?string $modelLabel = 'audit entry';

    protected static ?string $pluralModelLabel = 'audit log';

    /**
     * Log names shown in the "Area" filter.
     *
     * @var array<string, string>
     */
    public const AREAS = [
        AuditLogger::LOG_MODEL => 'Records',
        AuditLogger::LOG_SETTINGS => 'Settings',
        AuditLogger::LOG_AUTH => 'Sign-in',
        AuditLogger::LOG_SECURITY => 'Security',
        AuditLogger::LOG_ACCESS => 'Roles & access',
    ];

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->can('audit.view');
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['causer', 'subject']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y, h:i A')->sortable()
                    ->description(fn (Activity $record): string => $record->created_at?->diffForHumans() ?? ''),
                TextColumn::make('causer.name')->label('By')
                    ->placeholder('System / guest')
                    ->description(fn (Activity $record): ?string => FormData::from(['v' => $record->getExtraProperty('ip')])->nullableString('v')),
                TextColumn::make('log_name')->label('Area')->badge()
                    ->formatStateUsing(fn (?string $state): string => self::AREAS[$state] ?? Str::headline((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        AuditLogger::LOG_SECURITY => 'danger',
                        AuditLogger::LOG_AUTH => 'info',
                        AuditLogger::LOG_ACCESS => 'warning',
                        AuditLogger::LOG_SETTINGS => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('description')->label('What')->wrap()
                    ->description(fn (Activity $record): ?string => self::changedKeysSummary($record)),
                TextColumn::make('subject_type')->label('Record')
                    ->formatStateUsing(fn (Activity $record): string => AuditSubjects::typeLabel($record->subject_type))
                    ->description(fn (Activity $record): ?string => self::subjectLabel($record))
                    ->url(fn (Activity $record): ?string => AuditSubjects::url($record->subject))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Area')->options(self::AREAS),
                SelectFilter::make('event')->label('Action')
                    ->options(fn (): array => self::eventOptions()),
                SelectFilter::make('subject_type')->label('Record type')
                    ->options(function (): array {
                        $options = [];

                        foreach (array_keys(AuditServiceProvider::auditedModels()) as $class) {
                            $options[(new $class)->getMorphClass()] = AuditSubjects::typeLabel($class);
                        }

                        asort($options);

                        return $options;
                    }),
                SelectFilter::make('causer_id')->label('By')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => User::query()
                        ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->limit(20)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => User::query()->whereKey($value)->first()?->name)
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $q, $id) => $q
                        ->where('causer_type', (new User)->getMorphClass())->where('causer_id', $id))),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->native(false),
                        DatePicker::make('until')->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(fn (array $data): array => array_filter([
                        ($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ])),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (Activity $record): string => $record->description)
                    ->modalDescription(fn (Activity $record): string => $record->created_at?->format('D, d M Y · h:i:s A').' · '.($record->causer->name ?? 'System / guest'))
                    ->modalContent(fn (Activity $record) => view('filament.audit.details', [
                        'activity' => $record,
                        'changes' => self::changes($record),
                        'extra' => self::extraProperties($record),
                        'subjectUrl' => AuditSubjects::url($record->subject),
                        'subjectType' => AuditSubjects::typeLabel($record->subject_type),
                        'subjectLabel' => self::subjectLabel($record),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->slideOver(),
            ])
            ->recordAction('details')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading('Nothing recorded yet')
            ->emptyStateDescription('Changes, sign-ins and security events appear here as they happen.');
    }

    /**
     * old → new rows for the details modal.
     *
     * @return list<array{key: string, old: mixed, new: mixed}>
     */
    public static function changes(Activity $record): array
    {
        $old = (array) ($record->properties['old'] ?? []);
        $new = (array) ($record->properties['attributes'] ?? []);
        $rows = [];

        foreach (array_unique([...array_keys($new), ...array_keys($old)]) as $key) {
            $rows[] = ['key' => (string) $key, 'old' => $old[$key] ?? null, 'new' => $new[$key] ?? null];
        }

        foreach (['added' => 'new', 'removed' => 'old'] as $property => $side) {
            if (filled($record->properties[$property] ?? null)) {
                $rows[] = ['key' => $property, 'old' => $side === 'old' ? $record->properties[$property] : null, 'new' => $side === 'new' ? $record->properties[$property] : null];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public static function extraProperties(Activity $record): array
    {
        return collect($record->properties?->all() ?? [])
            ->except(['old', 'attributes', 'added', 'removed', 'label'])
            ->all();
    }

    private static function changedKeysSummary(Activity $record): ?string
    {
        if ($record->event !== 'updated') {
            return null;
        }

        $keys = array_keys((array) ($record->properties['attributes'] ?? []));

        return $keys === [] ? null : Str::limit(collect($keys)->map(fn (string $key): string => Str::headline($key))->implode(', '), 90);
    }

    private static function subjectLabel(Activity $record): ?string
    {
        if ($record->subject !== null) {
            return AuditSubjects::label($record->subject);
        }

        $label = FormData::from($record->properties?->all())->nullableString('label');

        return $label ?? ($record->subject_id ? '#'.FormData::textOf($record->subject_id).' (deleted)' : null);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function eventOptions(): array
    {
        $options = [];

        foreach (Activity::query()->whereNotNull('event')->distinct()->orderBy('event')->pluck('event') as $event) {
            if (is_string($event)) {
                $options[$event] = Str::headline($event);
            }
        }

        return $options;
    }
}
