<?php

namespace App\Filament\Resources\IssuedCertificates;

use App\Enums\CertificateType;
use App\Filament\Resources\IssuedCertificates\Pages\ManageIssuedCertificates;
use App\Models\CertificateTemplate;
use App\Models\Event;
use App\Models\IssuedCertificate;
use App\Models\Participant;
use App\Models\User;
use App\Services\Certificates\CertificateIssuer;
use App\Support\FormData;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component as LivewireComponent;
use UnitEnum;

/**
 * @extends resource<IssuedCertificate>
 */
class IssuedCertificateResource extends Resource
{
    protected static ?string $model = IssuedCertificate::class;

    protected static ?string $slug = 'certificates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?string $navigationLabel = 'Certificates';

    protected static ?string $modelLabel = 'certificate';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'recipient_name';

    /**
     * Staff see certificates of events they manage; certificates without an event only with "manage all".
     *
     * @return Builder<IssuedCertificate>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();
        $ids = $user?->managedEventIds();

        return parent::getEloquentQuery()
            ->with(['event', 'participant', 'template'])
            ->when($user === null, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($ids, fn (Builder $q, SupportCollection $ids) => $q->whereIn('event_id', $ids->all()));
    }

    /**
     * Events the signed-in staff member manages, for selects.
     *
     * @return array<int, string>
     */
    public static function eventOptions(): array
    {
        /** @var User|null $user */
        $user = auth()->user();
        $ids = $user?->managedEventIds();

        return Event::query()
            ->when($ids, fn (Builder $q, SupportCollection $ids) => $q->whereIn('id', $ids->all()))
            ->orderBy('starts_at')
            ->get(['id', 'name'])
            ->mapWithKeys(fn (Event $event): array => [$event->id => $event->name])
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('recipient_name')->label('Recipient')->searchable()->sortable()->weight('medium')
                    ->description(fn (IssuedCertificate $record): ?string => $record->participant->code ?? ($record->type === CertificateType::Coordinator ? 'Coordinator' : null)),
                TextColumn::make('type')->badge()
                    ->formatStateUsing(fn (IssuedCertificate $record): string => $record->type->getLabel().($record->position ? ' · '.($record->data['position.ordinal'] ?? $record->position) : '')),
                TextColumn::make('event.name')->label('Event')->placeholder('—')->searchable()->sortable(),
                TextColumn::make('template.name')->label('Template')->placeholder('Classic')->toggleable(),
                TextColumn::make('code')->fontFamily('mono')->size('xs')->copyable()->searchable()->toggleable(),
                TextColumn::make('issued_at')->label('Issued')->date('d M Y')->sortable(),
                TextColumn::make('status')->badge()
                    ->state(fn (IssuedCertificate $record): string => $record->isRevoked() ? 'Revoked' : 'Valid')
                    ->color(fn (string $state): string => $state === 'Valid' ? 'success' : 'danger')
                    ->tooltip(fn (IssuedCertificate $record): ?string => $record->revoked_reason),
                TextColumn::make('emailed_at')->label('E-mailed')->since()->placeholder('Not yet')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('event_id')->label('Event')->options(fn (): array => static::eventOptions())->searchable(),
                SelectFilter::make('type')->options(CertificateType::class),
                TernaryFilter::make('revoked')->label('Status')->trueLabel('Revoked')->falseLabel('Valid')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('revoked_at'),
                        false: fn (Builder $q) => $q->whereNull('revoked_at'),
                    ),
                TernaryFilter::make('emailed')->label('E-mailed')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('emailed_at'),
                        false: fn (Builder $q) => $q->whereNull('emailed_at'),
                    ),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->button()->size('sm')
                    ->url(fn (IssuedCertificate $record): string => route('certificates.download', $record))
                    ->openUrlInNewTab(),
                ActionGroup::make([
                    Action::make('verify')->label('Verification page')->icon(Heroicon::OutlinedShieldCheck)
                        ->url(fn (IssuedCertificate $record): string => $record->verifyUrl())->openUrlInNewTab(),
                    self::emailAction(),
                    self::reissueAction(),
                    self::revokeAction(),
                ]),
            ])
            ->toolbarActions([
                BulkAction::make('emailSelected')
                    ->label('E-mail selected')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()
                    ->modalDescription('Each recipient receives their certificate PDF by e-mail. Revoked certificates are skipped.')
                    ->action(function (Collection $records, CertificateIssuer $issuer): void {
                        $sent = $records->filter(fn (Model $record): bool => $record instanceof IssuedCertificate && Gate::allows('update', $record) && $issuer->email($record))->count();

                        Notification::make()->success()->title(trans_choice(':count certificate e-mailed|:count certificates e-mailed', $sent))->send();
                    }),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCheckBadge)
            ->emptyStateHeading('No certificates issued yet')
            ->emptyStateDescription('Generate certificates for an event after marking attendance or declaring results.');
    }

    /**
     * Bulk "Generate certificates" for one event (Events table, Results page).
     *
     * @param  (\Closure(Event): ?Event)|null  $event  resolves the event from the record; null asks for it in the form
     */
    public static function generateAction(?\Closure $event = null, string $name = 'generateCertificates'): Action
    {
        $resolve = fn (mixed $record): ?Event => $event !== null && $record instanceof Event ? $event($record) : null;

        return Action::make($name)
            ->label('Generate certificates')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->modalHeading('Generate certificates')
            ->modalDescription('Participation: everyone marked present. Winners: every member of each placed team. Already issued certificates are skipped, so this is safe to run again.')
            ->modalSubmitActionLabel('Generate')
            ->visible(fn (mixed $record = null): bool => ($target = $resolve($record)) === null
                ? (bool) auth()->user()?->can('certificates.issue')
                : Gate::allows('issueForEvent', [IssuedCertificate::class, $target]))
            ->schema(fn (mixed $record = null): array => array_values(array_filter([
                $resolve($record) === null
                    ? Select::make('event_id')->label('Event')->options(fn (): array => static::eventOptions())->searchable()->required()
                    : null,
                CheckboxList::make('types')
                    ->label('Certificates')
                    ->options([
                        CertificateType::Participation->value => 'Participation (attendees marked present)',
                        CertificateType::Winner->value => 'Winners (declared results)',
                        CertificateType::Coordinator->value => 'Coordinators of the event',
                    ])
                    ->default([CertificateType::Participation->value, CertificateType::Winner->value])
                    ->required(),
                Toggle::make('email')->label('E-mail newly issued certificates to their recipients')->default(false),
            ])))
            ->action(function (array $data, CertificateIssuer $issuer, mixed $record = null) use ($resolve): void {
                $event = $resolve($record) ?? Event::query()->whereKey($data['event_id'] ?? null)->firstOrFail();
                Gate::authorize('issueForEvent', [IssuedCertificate::class, $event]);

                $issued = 0;
                $existing = 0;

                foreach ((array) $data['types'] as $type) {
                    $type = CertificateType::from($type);
                    $before = now()->subSecond();
                    $counts = $issuer->issueForEvent($event, $type, auth()->user());
                    $issued += $counts['issued'];
                    $existing += $counts['existing'];

                    if ($data['email'] ?? false) {
                        IssuedCertificate::query()
                            ->where('event_id', $event->getKey())->where('type', $type->value)
                            ->valid()->whereNull('emailed_at')->where('created_at', '>=', $before)
                            ->get()
                            ->each(fn (IssuedCertificate $certificate): bool => $issuer->email($certificate));
                    }
                }

                Notification::make()
                    ->success()
                    ->title(trans_choice(':count new certificate|:count new certificates', $issued).' for '.$event->name)
                    ->body($existing > 0 ? trans_choice(':count was already issued.|:count were already issued.', $existing) : null)
                    ->send();
            });
    }

    /**
     * Manually issue a merit/custom (or any) certificate to chosen participants.
     */
    public static function issueManuallyAction(): Action
    {
        return Action::make('issueManually')
            ->label('Issue certificate')
            ->icon(Heroicon::OutlinedPlus)
            ->visible(fn (): bool => Gate::allows('create', IssuedCertificate::class))
            ->modalDescription('For merit or special certificates. Participation and winner certificates are generated from each event.')
            ->schema([
                Select::make('type')->options(collect(CertificateType::cases())
                    ->filter(fn (CertificateType $type): bool => $type->forParticipants())
                    ->mapWithKeys(fn (CertificateType $type): array => [$type->value => $type->getLabel()])
                    ->all())
                    ->default(CertificateType::Merit->value)->required(),
                Select::make('event_id')->label('Event')->options(fn (): array => static::eventOptions())->searchable()
                    ->required(fn (): bool => ! (bool) auth()->user()?->canManageAllEvents())
                    ->helperText('Leave empty for a certificate about the whole symposium.'),
                Select::make('participants')->label('Participants')->multiple()->required()->maxItems(100)
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Participant::query()
                        ->join('users', 'users.id', '=', 'participants.user_id')
                        ->where(fn (Builder $q) => $q->where('participants.code', 'like', '%'.$search.'%')->orWhere('users.name', 'like', '%'.$search.'%'))
                        ->limit(25)
                        ->get(['participants.id', 'participants.code', 'users.name'])
                        ->mapWithKeys(fn (Participant $p): array => [$p->id => $p->code.' — '.FormData::textOf($p->getAttribute('name'))])
                        ->all())
                    ->getOptionLabelsUsing(fn (array $values): array => Participant::query()->with('user')->whereKey($values)->get()
                        ->mapWithKeys(fn (Participant $p): array => [$p->id => $p->code.' — '.$p->user->name])->all()),
                Select::make('template_id')->label('Template')
                    ->options(fn (Get $get): array => CertificateTemplate::query()->active()->where('type', $get('type'))->pluck('name', 'id')->all())
                    ->placeholder('Default for this type')
                    ->helperText('Overrides the event or site default for these certificates.'),
                Toggle::make('email')->label('E-mail the certificates')->default(false),
            ])
            ->action(function (array $data, CertificateIssuer $issuer): void {
                $type = CertificateType::from($data['type']);
                $event = filled($data['event_id'] ?? null) ? Event::query()->whereKey($data['event_id'])->firstOrFail() : null;

                if ($event !== null) {
                    Gate::authorize('issueForEvent', [IssuedCertificate::class, $event]);
                } else {
                    abort_unless(auth()->user()?->canManageAllEvents() === true, 403);
                }

                $count = 0;
                $template = filled($data['template_id'] ?? null)
                    ? CertificateTemplate::query()->active()->where('type', $type->value)->whereKey($data['template_id'])->firstOrFail()
                    : null;

                foreach (Participant::query()->with('user')->whereKey($data['participants'])->get() as $participant) {
                    $certificate = $issuer->issue($type, participant: $participant, event: $event, issuer: auth()->user());

                    if ($template !== null && $certificate->wasRecentlyCreated) {
                        $certificate->forceFill(['certificate_template_id' => $template->getKey()])->save();
                    }

                    $count += $certificate->wasRecentlyCreated ? 1 : 0;

                    if ($data['email'] ?? false) {
                        $issuer->email($certificate);
                    }
                }

                Notification::make()->success()->title(trans_choice(':count certificate issued|:count certificates issued', $count))->send();
            });
    }

    /**
     * ZIP of an event's certificates.
     */
    public static function archiveAction(?\Closure $event = null): Action
    {
        $resolve = fn (mixed $record): ?Event => $event !== null && $record instanceof Event ? $event($record) : null;

        return Action::make('downloadArchive')
            ->label('Download ZIP')
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->color('gray')
            ->visible(fn (): bool => (bool) auth()->user()?->can('certificates.view'))
            ->schema(fn (mixed $record = null): array => array_values(array_filter([
                $resolve($record) === null
                    ? Select::make('event_id')->label('Event')->options(fn (): array => static::eventOptions())->searchable()->required()
                    : null,
                Select::make('type')->options(CertificateType::class)->placeholder('All types'),
            ])))
            ->modalSubmitActionLabel('Download')
            ->modalDescription('All valid certificates of the event as one ZIP of PDFs (up to 500).')
            ->action(function (array $data, LivewireComponent $livewire, mixed $record = null) use ($resolve): void {
                $event = $resolve($record) ?? Event::query()->whereKey($data['event_id'] ?? null)->firstOrFail();
                $type = $data['type'] ?? null;

                $livewire->redirect(route('certificates.archive', array_filter([
                    'event' => $event->getKey(),
                    'type' => $type instanceof CertificateType ? $type->value : $type,
                ])));
            });
    }

    private static function emailAction(): Action
    {
        return Action::make('email')
            ->label(fn (IssuedCertificate $record): string => $record->emailed_at ? 'E-mail again' : 'E-mail')
            ->icon(Heroicon::OutlinedEnvelope)
            ->requiresConfirmation()
            ->modalDescription(fn (IssuedCertificate $record): string => 'Send the certificate PDF to '.($record->recipient_email ?? 'the recipient').'.')
            ->visible(fn (IssuedCertificate $record): bool => ! $record->isRevoked() && filled($record->recipient_email) && Gate::allows('update', $record))
            ->action(function (IssuedCertificate $record, CertificateIssuer $issuer): void {
                Gate::authorize('update', $record);
                $issuer->email($record);

                Notification::make()->success()->title('Certificate e-mailed')->send();
            });
    }

    private static function reissueAction(): Action
    {
        return Action::make('reissue')
            ->label(fn (IssuedCertificate $record): string => $record->isRevoked() ? 'Restore & re-issue' : 'Re-issue')
            ->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->modalDescription('Refreshes the name, college and event details and applies the current template. The verification code stays the same.')
            ->visible(fn (IssuedCertificate $record): bool => Gate::allows('update', $record))
            ->action(function (IssuedCertificate $record, CertificateIssuer $issuer): void {
                Gate::authorize('update', $record);
                $issuer->reissue($record, auth()->user());

                Notification::make()->success()->title('Certificate re-issued')->send();
            });
    }

    private static function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label('Revoke')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (IssuedCertificate $record): bool => ! $record->isRevoked() && Gate::allows('update', $record))
            ->modalDescription('The verification page will show this certificate as revoked and the recipient can no longer download it.')
            ->schema([Textarea::make('reason')->required()->maxLength(255)->rows(2)])
            ->modalSubmitActionLabel('Revoke')
            ->action(function (IssuedCertificate $record, array $data, CertificateIssuer $issuer): void {
                Gate::authorize('update', $record);
                $issuer->revoke($record, $data['reason']);

                Notification::make()->success()->title('Certificate revoked')->send();
            });
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageIssuedCertificates::route('/')];
    }
}
