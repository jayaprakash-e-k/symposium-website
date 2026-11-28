<?php

namespace App\Filament\Resources\Broadcasts;

use App\Filament\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Resources\Broadcasts\Pages\EditBroadcast;
use App\Filament\Resources\Broadcasts\Pages\ListBroadcasts;
use App\Filament\Resources\Broadcasts\Pages\ViewBroadcast;
use App\Filament\Resources\Broadcasts\RelationManagers\RecipientsRelationManager;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Support\StaffRoles;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Models\Department;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Mail\BroadcastAudience;
use App\Services\Mail\TemplateRegistry;
use App\Services\Mail\TemplateRenderer;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use LogicException;
use UnitEnum;

class BroadcastResource extends Resource
{
    protected static ?string $model = Broadcast::class;

    protected static ?string $slug = 'announcements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?string $navigationLabel = 'Announcements';

    protected static ?string $modelLabel = 'announcement';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function audience(): BroadcastAudience
    {
        return app(BroadcastAudience::class);
    }

    public static function author(): User
    {
        /** @var User */
        return auth()->user();
    }

    public static function form(Schema $schema): Schema
    {
        $participantTags = collect(app(TemplateRegistry::class)->participantVariables())->mapWithKeys(fn (array $m, string $k) => [$k => $m['label']])->all();

        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Message')
                    ->description('Personalise with variables such as {{ recipient.name }} or {{ participant.code }}.')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->columnSpan(2)
                    ->schema([
                        Select::make('email_template_id')
                            ->label('Start from a template')
                            ->placeholder('Write from scratch')
                            ->options(fn (): array => EmailTemplate::query()->where('is_system', false)->orderBy('name')->pluck('name', 'id')->all())
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $template = $state ? EmailTemplate::query()->where('is_system', false)->find($state) : null;

                                if ($template !== null) {
                                    $set('subject', $template->subject);
                                    $set('body', $template->body);
                                }
                            }),
                        TextInput::make('subject')->required()->maxLength(200)
                            ->rule(EmailTemplateResource::variablesRule(array_keys($participantTags))),
                        RichEditor::make('body')->required()
                            ->mergeTags($participantTags)
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
                                ['undo', 'redo'],
                            ])
                            ->rule(EmailTemplateResource::variablesRule(array_keys($participantTags)))
                            ->extraInputAttributes(['style' => 'min-height: 18rem']),
                    ]),
                Section::make('Audience')
                    ->description('Who receives this announcement.')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columnSpan(1)
                    ->schema([
                        Select::make('audience.type')
                            ->label('Send to')
                            ->options(fn (): array => static::audience()->options(static::author()))
                            ->default(BroadcastAudience::ALL)
                            ->required()
                            ->in(fn (): array => array_keys(static::audience()->options(static::author())))
                            ->live(),
                        Select::make('audience.events')
                            ->label('Events')
                            ->multiple()
                            ->options(fn (): array => static::audience()->eventOptions(static::author()))
                            ->in(fn (): array => array_keys(static::audience()->eventOptions(static::author())))
                            ->required(fn (Get $get): bool => $get('audience.type') === BroadcastAudience::EVENTS)
                            ->visible(fn (Get $get): bool => in_array($get('audience.type'), [BroadcastAudience::EVENTS, BroadcastAudience::LEADERS], true))
                            ->live(),
                        Select::make('audience.departments')
                            ->label('Departments')
                            ->multiple()
                            ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->required(fn (Get $get): bool => $get('audience.type') === BroadcastAudience::DEPARTMENTS)
                            ->visible(fn (Get $get): bool => $get('audience.type') === BroadcastAudience::DEPARTMENTS)
                            ->live(),
                        CheckboxList::make('audience.roles')
                            ->label('Roles')
                            ->options(fn (): array => app(StaffRoles::class)->options(static::author()))
                            ->required(fn (Get $get): bool => $get('audience.type') === BroadcastAudience::STAFF)
                            ->visible(fn (Get $get): bool => $get('audience.type') === BroadcastAudience::STAFF)
                            ->live(),
                        Text::make(fn (Get $get): HtmlString => static::recipientSummary(BroadcastAudience::normalise($get('audience')))),
                    ]),
            ]),
        ]);
    }

    /**
     * @param  array{type: string, events: list<int>, departments: list<int>, roles: list<string>}  $audience
     */
    public static function recipientSummary(array $audience): HtmlString
    {
        $query = static::audience()->query($audience, static::author());
        $count = (clone $query)->count();
        $sample = (clone $query)->limit(5)->pluck('name');

        return new HtmlString('<div class="rounded-lg bg-gray-50 p-3 text-sm dark:bg-white/5">'
            .'<p class="font-semibold text-gray-950 dark:text-white">'.e(number_format($count)).' '.e($count === 1 ? 'recipient' : 'recipients').'</p>'
            .($sample->isNotEmpty() ? '<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">'.e($sample->implode(', ')).($count > 5 ? ' …' : '').'</p>' : '')
            .'</div>');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Delivery')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('status')->badge()->color(fn (string $state): string => static::statusColor($state)),
                TextEntry::make('recipients_count')->label('Recipients')->numeric(),
                TextEntry::make('sent_count')->label('Delivered')->numeric(),
                TextEntry::make('failed_count')->label('Failed')->numeric(),
                TextEntry::make('author.name')->label('Sent by')->placeholder('—'),
                TextEntry::make('sent_at')->label('Sent at')->dateTime('d M Y, h:i A')->placeholder('Not sent'),
                TextEntry::make('audience')->label('Audience')->columnSpan(2)
                    ->state(fn (Broadcast $record): string => static::audienceLabel($record)),
            ]),
            Section::make('Message')->columnSpanFull()->schema([
                TextEntry::make('subject'),
                TextEntry::make('body')->html()->label('Body')
                    ->state(fn (Broadcast $record): string => app(TemplateRenderer::class)->sanitize($record->body)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')->searchable()->weight('medium')->limit(60)
                    ->description(fn (Broadcast $record): string => static::audienceLabel($record)),
                TextColumn::make('status')->badge()->color(fn (string $state): string => static::statusColor($state))
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('recipients_count')->label('Recipients')->numeric()->alignEnd(),
                TextColumn::make('sent_count')->label('Delivered')->numeric()->alignEnd()->toggleable(),
                TextColumn::make('failed_count')->label('Failed')->numeric()->alignEnd()->toggleable()
                    ->color(fn (int $state): ?string => $state > 0 ? 'danger' : null),
                TextColumn::make('author.name')->label('By')->toggleable(),
                TextColumn::make('sent_at')->label('Sent')->since()->placeholder('Draft')->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    static::sendAction(),
                    DeleteAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedMegaphone)
            ->emptyStateHeading('No announcements yet')
            ->emptyStateDescription('Email participants about schedule changes, reminders and results.')
            ->emptyStateActions([CreateAction::make()->label('New announcement')]);
    }

    public static function sendAction(): Action
    {
        return Action::make('send')
            ->label('Send now')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Send this announcement?')
            ->modalDescription(fn (Broadcast $record): string => 'It will be emailed to '.number_format(static::audience()->query($record->audience, static::author())->count()).' recipient(s). Sent announcements cannot be edited or recalled.')
            ->modalSubmitActionLabel('Send')
            ->visible(fn (Broadcast $record): bool => $record->status === 'draft' && Gate::allows('update', $record))
            ->action(function (Broadcast $record): void {
                Gate::authorize('update', $record);

                $count = static::audience()->query($record->audience, static::author())->count();

                if ($count === 0) {
                    Notification::make()->warning()->title('Nobody matches this audience')->send();

                    return;
                }

                // Delivery runs as the author: their event scope is re-applied in the job.
                $record->forceFill(['status' => 'queued', 'recipients_count' => $count, 'created_by' => auth()->id()])->save();
                SendBroadcast::dispatch($record);

                Notification::make()->success()->title('Announcement is being sent')->body(number_format($count).' recipient(s).')->send();
            });
    }

    /**
     * @param  (Closure(): Model)|null  $resolve  how to find the broadcast when the action has no record (table header)
     */
    public static function retryFailedAction(?Closure $resolve = null): Action
    {
        $broadcast = function (?Model $record) use ($resolve): Broadcast {
            $model = $resolve !== null ? $resolve() : $record;

            if (! $model instanceof Broadcast) {
                throw new LogicException('The retry action needs an announcement.');
            }

            return $model;
        };

        return Action::make('retryFailed')
            ->label('Retry failed')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Retry failed deliveries?')
            ->modalDescription(fn (?Model $record): string => 'Re-sends the announcement to the '.number_format($broadcast($record)->failed_count).' recipient(s) whose delivery failed. Everyone else is left alone.')
            ->modalSubmitActionLabel('Retry')
            ->visible(fn (?Model $record): bool => $broadcast($record)->status === 'sent' && $broadcast($record)->failed_count > 0 && Gate::allows('view', $broadcast($record)))
            ->action(function (?Model $record) use ($broadcast): void {
                $model = $broadcast($record);
                Gate::authorize('view', $model);

                SendBroadcast::dispatch($model, onlyFailed: true);

                $model->refresh();
                Notification::make()
                    ->success()
                    ->title($model->failed_count === 0 ? 'Failed deliveries re-sent' : 'Retry started')
                    ->body(number_format($model->failed_count).' recipient(s) still failing.')
                    ->send();
            });
    }

    public static function audienceLabel(Broadcast $record): string
    {
        $audience = $record->audience ?? [];
        $label = static::audience()->options(static::author())[$audience['type'] ?? ''] ?? ucfirst(str_replace('_', ' ', (string) ($audience['type'] ?? '')));
        $count = count($audience['events'] ?? []) + count($audience['departments'] ?? []) + count($audience['roles'] ?? []);

        return $label.($count > 0 ? " ({$count} selected)" : '');
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'sent' => 'success',
            'sending', 'queued' => 'warning',
            'failed' => 'danger',
            default => 'gray',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBroadcasts::route('/'),
            'create' => CreateBroadcast::route('/create'),
            'view' => ViewBroadcast::route('/{record}'),
            'edit' => EditBroadcast::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            RecipientsRelationManager::class,
        ];
    }
}
