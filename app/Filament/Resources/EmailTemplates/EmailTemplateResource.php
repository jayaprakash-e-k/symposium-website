<?php

namespace App\Filament\Resources\EmailTemplates;

use App\Filament\Resources\EmailTemplates\Pages\CreateEmailTemplate;
use App\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use App\Mail\CustomMail;
use App\Models\EmailTemplate;
use App\Services\Mail\RenderedTemplate;
use App\Services\Mail\TemplateDefinition;
use App\Services\Mail\TemplateMailer;
use App\Services\Mail\TemplateRegistry;
use App\Services\Mail\TemplateRepository;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use UnitEnum;

class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    protected static ?string $slug = 'email-templates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?string $navigationLabel = 'Email templates';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function registry(): TemplateRegistry
    {
        return app(TemplateRegistry::class);
    }

    public static function definition(?EmailTemplate $record): TemplateDefinition
    {
        return static::registry()->definitionFor($record ?? TemplateRegistry::CUSTOM_PREFIX.'new');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Content')
                    ->description('Use variables like {{ recipient.name }} (type them or use the { } button). Add a button with {{ button:Label|action_url }}.')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('subject')
                            ->required()
                            ->maxLength(200)
                            ->rule(static::variablesRule()),
                        RichEditor::make('body')
                            ->required()
                            ->mergeTags(fn (?EmailTemplate $record): array => static::definition($record)->mergeTags())
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
                                ['undo', 'redo'],
                            ])
                            ->rule(static::variablesRule())
                            ->extraInputAttributes(['style' => 'min-height: 22rem']),
                    ]),
                Section::make('Settings')
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->disabled(fn (?EmailTemplate $record): bool => (bool) $record?->is_system),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(500)
                            ->disabled(fn (?EmailTemplate $record): bool => (bool) $record?->is_system),
                        Toggle::make('is_active')
                            ->label('Send this email')
                            ->default(true)
                            ->helperText(fn (?EmailTemplate $record): string => static::definition($record)->canDisable
                                ? 'When off, this email is not sent.'
                                : 'Required for sign-in and security; it is always sent.')
                            ->disabled(fn (?EmailTemplate $record): bool => ! static::definition($record)->canDisable),
                        View::make('filament.email-templates.variables')
                            ->viewData(fn (?EmailTemplate $record): array => ['definition' => static::definition($record)]),
                    ]),
            ]),
        ]);
    }

    /**
     * Rejects variables the template can't provide (they would render empty).
     *
     * @param  list<string>|null  $allowed  explicit variable list (e.g. announcements); defaults to the record's definition
     */
    public static function variablesRule(?array $allowed = null): Closure
    {
        return function (mixed $record) use ($allowed): Closure {
            $allowed ??= array_keys(static::definition($record instanceof EmailTemplate ? $record : null)->variables);

            return function (string $attribute, mixed $value, Closure $fail) use ($allowed): void {
                $html = is_string($value) ? $value : (string) json_encode($value);
                $unknown = app(TemplateMailer::class)->renderer()->unknownVariables('', $html, $allowed);

                if ($unknown !== []) {
                    $fail('Unknown variable(s): '.implode(', ', array_map(fn (string $v): string => '{{ '.$v.' }}', $unknown)).'. Use the variables listed.');
                }
            };
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->defaultGroup(null)
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium')
                    ->description(fn (EmailTemplate $record): ?string => $record->description),
                TextColumn::make('key')->fontFamily('mono')->size('xs')->color('gray')->toggleable(),
                TextColumn::make('group')->label('Area')->badge()->color('gray')
                    ->state(fn (EmailTemplate $record): string => static::registry()->definitionFor($record)->group),
                TextColumn::make('subject')->limit(50)->toggleable(),
                TextColumn::make('kind')->label('Type')->badge()
                    ->state(fn (EmailTemplate $record): string => match (true) {
                        ! $record->is_system => 'Custom',
                        app(TemplateRepository::class)->isCustomised($record) => 'Customised',
                        default => 'Default',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Custom' => 'info',
                        'Customised' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')->label('Sent')->boolean(),
                TextColumn::make('editor.name')->label('Last edited by')->placeholder('—')->toggleable(),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('is_system')->label('Type')->trueLabel('System emails')->falseLabel('Custom templates'),
                TernaryFilter::make('is_active')->label('Sent'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    static::previewAction(fn (mixed $record): array => self::recordContent($record)),
                    static::sendTestAction(fn (mixed $record): array => self::recordContent($record)),
                    static::resetAction(),
                    DeleteAction::make()->visible(fn (EmailTemplate $record): bool => Gate::allows('delete', $record)),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedEnvelope)
            ->emptyStateHeading('No email templates')
            ->emptyStateDescription('System emails appear here automatically. Create custom templates for announcements.')
            ->emptyStateActions([CreateAction::make()->label('New custom template')]);
    }

    /**
     * @param  Closure(mixed $record, mixed $livewire): array{subject: string, body: string|array<mixed>, record: ?EmailTemplate}  $content
     */
    public static function previewAction(Closure $content): Action
    {
        return Action::make('preview')
            ->label('Preview')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->modalHeading('Preview with sample data')
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalContent(function (mixed $record, mixed $livewire) use ($content): Htmlable {
                $rendered = static::renderSample($content($record, $livewire));

                return new HtmlString(view('filament.email-templates.preview', [
                    'subject' => $rendered->subject,
                    'html' => app(TemplateMailer::class)->previewHtml($rendered),
                ])->render());
            });
    }

    /**
     * @param  Closure(mixed $record, mixed $livewire): array{subject: string, body: string|array<mixed>, record: ?EmailTemplate}  $content
     */
    public static function sendTestAction(Closure $content): Action
    {
        return Action::make('sendTest')
            ->label('Send test to me')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Send a test email?')
            ->modalDescription(fn (): string => 'A copy filled with sample data will be sent to '.auth()->user()?->email.'.')
            ->modalSubmitActionLabel('Send test')
            ->action(function (mixed $record, mixed $livewire) use ($content): void {
                Gate::authorize('viewAny', EmailTemplate::class);
                $rendered = static::renderSample($content($record, $livewire));
                $rendered = new RenderedTemplate('[TEST] '.$rendered->subject, $rendered->html, $rendered->text, $rendered->preheader);

                Mail::to(auth()->user())->send(new CustomMail($rendered));

                Notification::make()->success()->title('Test email sent')->body('Check '.auth()->user()?->email.'.')->send();
            });
    }

    public static function resetAction(): Action
    {
        return Action::make('reset')
            ->label('Reset to default')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Reset this email to the default text?')
            ->modalDescription('Your changes to the subject and body will be replaced by the built-in default. This cannot be undone.')
            ->modalSubmitActionLabel('Reset')
            ->visible(fn (EmailTemplate $record): bool => $record->is_system
                && Gate::allows('update', $record)
                && app(TemplateRepository::class)->isCustomised($record))
            ->action(function (EmailTemplate $record, mixed $livewire): void {
                Gate::authorize('update', $record);
                app(TemplateRepository::class)->reset($record);
                $record->forceFill(['updated_by' => auth()->id()])->save();

                if ($livewire instanceof EditEmailTemplate) {
                    $livewire->refreshFormData(['subject', 'body', 'is_active']);
                }

                Notification::make()->success()->title('Template reset to default')->send();
            });
    }

    /**
     * Preview content from an edit form's state.
     *
     * @param  array<string, mixed>  $state
     * @return array{subject: string, body: string|array<mixed>, record: ?EmailTemplate}
     */
    public static function contentFromState(array $state, ?EmailTemplate $record = null): array
    {
        $body = $state['body'] ?? '';

        return [
            'subject' => is_string($state['subject'] ?? null) ? $state['subject'] : '',
            'body' => is_array($body) ? $body : (is_string($body) ? $body : ''),
            'record' => $record,
        ];
    }

    /**
     * @param  array{subject: string, body: string|array<mixed>, record: ?EmailTemplate}  $content
     */
    public static function renderSample(array $content): RenderedTemplate
    {
        $mailer = app(TemplateMailer::class);
        $body = is_string($content['body']) ? $content['body'] : '';

        return $mailer->renderContent(
            $content['subject'],
            $body,
            $mailer->sampleValues($content['record'] ?? TemplateRegistry::CUSTOM_PREFIX.'preview'),
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailTemplates::route('/'),
            'create' => CreateEmailTemplate::route('/create'),
            'edit' => EditEmailTemplate::route('/{record}/edit'),
        ];
    }

    /**
     * Preview / test-mail content of a saved template (table row actions).
     *
     * @return array{subject: string, body: string, record: ?EmailTemplate}
     */
    private static function recordContent(mixed $record): array
    {
        return $record instanceof EmailTemplate
            ? ['subject' => $record->subject, 'body' => $record->body, 'record' => $record]
            : ['subject' => '', 'body' => '', 'record' => null];
    }
}
