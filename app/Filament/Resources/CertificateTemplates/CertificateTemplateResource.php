<?php

namespace App\Filament\Resources\CertificateTemplates;

use App\Enums\CertificateType;
use App\Filament\Resources\CertificateTemplates\Pages\CreateCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\EditCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\ListCertificateTemplates;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Support\DepartmentScope;
use App\Models\CertificateTemplate;
use App\Models\Signatory;
use App\Services\Certificates\CertificateFonts;
use App\Services\Certificates\CertificateLayout;
use App\Services\Certificates\CertificatePresets;
use App\Services\Certificates\CertificateVariables;
use App\Settings\BrandingSettings;
use App\Support\Branding;
use App\Support\FormData;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component as LivewireComponent;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use UnitEnum;

class CertificateTemplateResource extends Resource
{
    protected static ?string $model = CertificateTemplate::class;

    protected static ?string $slug = 'certificate-templates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?string $navigationLabel = 'Certificate templates';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Group::make()->columnSpan(['default' => 3, 'xl' => 2])->schema([
                    Section::make('Preview')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            View::make('filament.certificates.preview')
                                ->viewData(fn (Get $get): array => static::previewData($get)),
                        ]),
                    Section::make('Text fields')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->description('Each field is a box of text placed on the page. Combine your own words with variables.')
                        ->schema([
                            Repeater::make('fields')
                                ->hiddenLabel()
                                ->schema(static::fieldSchema())
                                ->default(static::starterFields())
                                ->minItems(1)
                                ->maxItems(30)
                                ->reorderable()
                                ->cloneable()
                                ->collapsible()
                                ->live()
                                ->itemLabel(fn (array $state): string => Str::limit(trim((string) ($state['content'] ?? '')) ?: 'Empty field', 60))
                                ->addActionLabel('Add text field'),
                        ]),
                    Section::make('Signatures')
                        ->icon(Heroicon::OutlinedPencil)
                        ->description('Place signature images on the page. Add signatories in Settings → Signatures.')
                        ->collapsible()
                        ->schema([
                            Repeater::make('signatures')
                                ->hiddenLabel()
                                ->schema(static::signatureSchema())
                                ->default([])
                                ->maxItems(4)
                                ->reorderable()
                                ->collapsible()
                                ->live()
                                ->itemLabel(fn (array $state): string => Signatory::withTrashed()->whereKey($state['signatory_id'] ?? null)->first()?->label() ?? 'Signature')
                                ->addActionLabel('Add signature'),
                        ]),
                    Section::make('Verification QR code')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->description('Links to the public verification page for this certificate.')
                        ->columns(4)
                        ->schema([
                            Toggle::make('qr.enabled')->label('Print QR code')->default(true)->live()->columnSpanFull(),
                            self::millimetres('qr.x_mm', 'X (mm)', 'width', 255)->visible(fn (Get $get): bool => (bool) $get('qr.enabled')),
                            self::millimetres('qr.y_mm', 'Y (mm)', 'height', 168)->visible(fn (Get $get): bool => (bool) $get('qr.enabled')),
                            TextInput::make('qr.size_mm')->label('Size (mm)')->numeric()->minValue(10)->maxValue(80)->default(26)->required()->live(debounce: 500)
                                ->visible(fn (Get $get): bool => (bool) $get('qr.enabled')),
                        ]),
                ]),
                Group::make()->columnSpan(['default' => 3, 'xl' => 1])->schema([
                    Section::make('Template')
                        ->icon(Heroicon::OutlinedCog6Tooth)
                        ->schema([
                            TextInput::make('name')->required()->maxLength(120),
                            Select::make('type')->options(CertificateType::class)->required()->default(CertificateType::Participation->value)
                                ->helperText('Which certificates this template is used for.'),
                            Select::make('orientation')->options(['landscape' => 'A4 landscape', 'portrait' => 'A4 portrait'])
                                ->default('landscape')->required()->selectablePlaceholder(false)->live(),
                            Select::make('department_id')->label('Department')
                                ->options(fn (): array => DepartmentScope::options())
                                ->placeholder('All departments')
                                ->visible(fn (): bool => DepartmentResource::isMultiDepartment())
                                ->helperText('A department template is the default only for that department’s events.'),
                            Toggle::make('is_default')->label('Default for this type')
                                ->helperText('Used for every event that has not picked another template.'),
                            Toggle::make('is_active')->label('Active')->default(true),
                            FileUpload::make('background')
                                ->label('Background image')
                                ->image()
                                ->disk('public')->directory('certificates/backgrounds')->visibility('public')
                                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->rule('mimes:png,jpg,jpeg,webp')
                                ->maxSize(8192)
                                ->live()
                                ->helperText('Your designed certificate without the names (PNG/JPG/WebP, max 8 MB). A4 at 300 dpi is 3508 × 2480 px landscape. PDF backgrounds are not supported — export the design as an image.'),
                        ]),
                    Section::make()->schema([
                        View::make('filament.certificates.variables')
                            ->viewData(fn (): array => ['variables' => app(CertificateVariables::class)->definitions()]),
                    ]),
                ]),
            ]),
        ]);
    }

    /**
     * @return array<int, Component>
     */
    public static function fieldSchema(): array
    {
        return [
            Grid::make(6)->schema([
                TextInput::make('content')->label('Text')->required()->maxLength(300)->columnSpanFull()
                    ->placeholder('{{ participant.name }}')
                    ->live(debounce: 500)
                    ->rule(static::knownVariablesRule()),
                self::millimetres('x_mm', 'X (mm)', 'width', 20),
                self::millimetres('y_mm', 'Y (mm)', 'height', 90),
                self::millimetres('width_mm', 'Width (mm)', 'width', 257)->minValue(5),
                TextInput::make('size_pt')->label('Size (pt)')->numeric()->minValue(4)->maxValue(120)->default(16)->required()->live(debounce: 500),
                Select::make('font')->options(CertificateFonts::options())->default('instrument')->required()->selectablePlaceholder(false)->live()->columnSpan(2),
                ColorPicker::make('color')->hex()->default('#111827')->required()->rule('regex:/^#[0-9a-fA-F]{6}$/')->live(debounce: 500)->columnSpan(2),
                ToggleButtons::make('align')->options(['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'])
                    ->default('center')->inline()->grouped()->required()->live()->columnSpan(2),
                Toggle::make('bold')->inline(false)->live(),
                Toggle::make('italic')->inline(false)->live(),
                Toggle::make('uppercase')->label('CAPS')->inline(false)->live(),
            ]),
        ];
    }

    /**
     * @return array<int, Component>
     */
    public static function signatureSchema(): array
    {
        return [
            Grid::make(6)->schema([
                Select::make('signatory_id')->label('Signatory')->required()->columnSpanFull()
                    ->options(fn (mixed $state): array => Signatory::options() + (is_numeric($state) && ! array_key_exists((int) $state, Signatory::options()) ? [(int) $state => Signatory::withTrashed()->whereKey($state)->first()?->label().' (inactive)'] : []))
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! Signatory::withTrashed()->whereKey($value)->exists()) {
                            $fail('Choose a signatory from Settings → Signatures.');
                        }
                    })
                    ->live(),
                self::millimetres('x_mm', 'X (mm)', 'width', 30),
                self::millimetres('y_mm', 'Y (mm)', 'height', 160),
                self::millimetres('width_mm', 'Width (mm)', 'width', 60)->minValue(10),
                TextInput::make('height_mm')->label('Image height (mm)')->numeric()->minValue(6)->maxValue(40)->default(16)->required()->live(debounce: 500),
                TextInput::make('size_pt')->label('Text size (pt)')->numeric()->minValue(5)->maxValue(24)->default(9)->required()->live(debounce: 500),
                Select::make('font')->options(CertificateFonts::options())->default('instrument')->required()->selectablePlaceholder(false)->live(),
                ColorPicker::make('color')->hex()->default('#111827')->required()->rule('regex:/^#[0-9a-fA-F]{6}$/')->live(debounce: 500)->columnSpan(2),
                ToggleButtons::make('align')->options(['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'])
                    ->default('center')->inline()->grouped()->required()->live()->columnSpan(2),
                Toggle::make('show_name')->label('Name')->default(true)->inline(false)->live(),
                Toggle::make('show_designation')->label('Designation')->default(true)->inline(false)->live(),
                Toggle::make('show_line')->label('Line')->default(true)->inline(false)->live()
                    ->helperText('Off when the background already has signature lines.'),
            ]),
        ];
    }

    /**
     * Numeric millimetre input limited to the page size for the chosen orientation.
     *
     * @param  'width'|'height'  $axis
     */
    private static function millimetres(string $name, string $label, string $axis, float $default): TextInput
    {
        $limit = function (Get $get) use ($axis, $name): int {
            $orientation = FormData::textOf(str_starts_with($name, 'qr.') ? $get('orientation') : $get('../../orientation'), 'landscape');
            [$width, $height] = CertificateTemplate::pageSizeFor($orientation);

            return $axis === 'width' ? $width : $height;
        };

        return TextInput::make($name)->label($label)->numeric()->required()->default($default)
            ->minValue(0)->maxValue($limit)->live(debounce: 500);
    }

    public static function knownVariablesRule(): Closure
    {
        return fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            $unknown = app(CertificateVariables::class)->unknown(FormData::textOf($value));

            if ($unknown !== []) {
                $fail('Unknown variable(s): '.implode(', ', $unknown).'. Use the variables listed on the right.');
            }
        };
    }

    /**
     * A sensible layout to start from (A4 landscape).
     *
     * @return list<array<string, mixed>>
     */
    public static function starterFields(): array
    {
        $field = fn (string $content, float $y, float $size, string $font = 'instrument', bool $bold = false, string $color = '#5b5a57', bool $uppercase = false): array => [
            'content' => $content, 'x_mm' => 20, 'y_mm' => $y, 'width_mm' => 257, 'font' => $font, 'size_pt' => $size,
            'bold' => $bold, 'italic' => false, 'color' => $color, 'align' => 'center', 'uppercase' => $uppercase,
        ];

        return [
            $field('{{ college.name }}', 22, 14, 'grotesk', true, '#111113'),
            $field('{{ symposium.full_name }}', 30, 9, 'jetbrains', false, '#5b5a57', true),
            $field('Certificate of Participation', 50, 32, 'grotesk', true, '#111113'),
            $field('This is proudly presented to', 72, 9, 'jetbrains', false, '#5b5a57', true),
            $field('{{ participant.name }}', 82, 30, 'grotesk', true, '#111113'),
            $field('of {{ participant.college }}, for participating in {{ event.name }} held on {{ event.date }}.', 104, 13),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function previewData(Get $get): array
    {
        $orientation = $get('orientation') === 'portrait' ? 'portrait' : 'landscape';
        [$width, $height] = CertificateTemplate::pageSizeFor($orientation);
        $layout = app(CertificateLayout::class);

        [$backgroundUrl, $pending] = self::backgroundPreviewUrl($get('background'));

        return [
            'pageWidth' => $width,
            'pageHeight' => $height,
            'backgroundUrl' => $backgroundUrl,
            'hasUnsavedUpload' => $pending,
            'boxes' => $layout->boxes(FormData::from($get('fields'))->all(), app(CertificateVariables::class)->samples(), $orientation),
            'qrBox' => $layout->qr(FormData::from($get('qr'))->all(), $orientation),
            'signatures' => static::previewSignatures(array_values(FormData::from($get('signatures'))->all()), $orientation),
        ];
    }

    /**
     * Signature slots for the browser preview (images through the permission-checked route).
     *
     * @param  array<int, mixed>  $slots
     * @return list<array<string, mixed>>
     */
    public static function previewSignatures(array $slots, string $orientation): array
    {
        $ids = array_map(fn (mixed $slot): ?int => FormData::from($slot)->nullableInt('signatory_id'), $slots);
        $people = Signatory::withTrashed()->whereKey(array_filter($ids))->get()->keyBy('id');

        return array_values(collect(app(CertificateLayout::class)->signatures($slots, $orientation))
            ->map(function (array $slot) use ($ids, $people): ?array {
                $person = $people->get($ids[$slot['index']] ?? null);

                return $person ? [...$slot, 'imageUrl' => route('signatures.image', $person), 'name' => $person->name, 'designation' => $person->designation] : null;
            })
            ->filter()
            ->all());
    }

    /**
     * @return array{0: ?string, 1: bool} [url, upload still pending]
     */
    private static function backgroundPreviewUrl(mixed $state): array
    {
        $file = is_array($state) ? Arr::first($state) : $state;

        if ($file instanceof TemporaryUploadedFile) {
            try {
                return [$file->temporaryUrl(), false];
            } catch (Throwable) {
                return [null, true];
            }
        }

        return [is_string($file) && $file !== '' ? Branding::url($file) : null, false];
    }

    /**
     * Clean form data before saving: numbers as numbers, flags as booleans, fields as a list.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalise(array $data): array
    {
        $number = fn (mixed $value, float $default = 0): float => is_numeric($value) ? round((float) $value, 2) : $default;

        $input = FormData::from($data);
        $font = fn (FormData $row, string $default): string => array_key_exists($row->string('font'), CertificateFonts::FONTS) ? $row->string('font') : $default;
        $align = fn (FormData $row, string $default): string => in_array($row->string('align'), ['left', 'center', 'right'], true) ? $row->string('align') : $default;

        $data['fields'] = array_map(fn (FormData $field): array => [
            'content' => trim($field->string('content')),
            'x_mm' => $number($field->get('x_mm') ?? 0),
            'y_mm' => $number($field->get('y_mm') ?? 0),
            'width_mm' => $number($field->get('width_mm') ?? 100, 100),
            'font' => $font($field, 'sans'),
            'size_pt' => $number($field->get('size_pt') ?? 14, 14),
            'bold' => $field->bool('bold'),
            'italic' => $field->bool('italic'),
            'color' => Branding::color($field->nullableString('color'), '#111827'),
            'align' => $align($field, 'left'),
            'uppercase' => $field->bool('uppercase'),
        ], $input->rows('fields'));

        $signatures = array_filter($input->rows('signatures'), fn (FormData $slot): bool => $slot->nullableInt('signatory_id') !== null);
        $data['signatures'] = array_map(fn (FormData $slot): array => [
            'signatory_id' => $slot->int('signatory_id'),
            'x_mm' => $number($slot->get('x_mm') ?? 0),
            'y_mm' => $number($slot->get('y_mm') ?? 0),
            'width_mm' => $number($slot->get('width_mm') ?? 60, 60),
            'height_mm' => $number($slot->get('height_mm') ?? 16, 16),
            'size_pt' => $number($slot->get('size_pt') ?? 9, 9),
            'font' => $font($slot, 'instrument'),
            'color' => Branding::color($slot->nullableString('color'), '#111827'),
            'align' => $align($slot, 'center'),
            'show_name' => $slot->bool('show_name', true),
            'show_designation' => $slot->bool('show_designation', true),
            'show_line' => $slot->bool('show_line', true),
        ], array_slice(array_values($signatures), 0, 4));

        $qr = $input->section('qr');
        $data['qr'] = [
            'enabled' => $qr->bool('enabled'),
            'x_mm' => $number($qr->get('x_mm') ?? 0),
            'y_mm' => $number($qr->get('y_mm') ?? 0),
            'size_mm' => $number($qr->get('size_mm') ?? 26, 26),
        ];

        if (! DepartmentResource::isMultiDepartment()) {
            $data['department_id'] = null;
        }

        return $data;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('type')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium')
                    ->description(fn (CertificateTemplate $record): string => $record->orientation === 'portrait' ? 'A4 portrait' : 'A4 landscape'),
                TextColumn::make('type')->badge()->sortable(),
                TextColumn::make('department.short_name')->label('Department')->placeholder('All')
                    ->visible(fn (): bool => DepartmentResource::isMultiDepartment()),
                IconColumn::make('is_default')->label('Default')->boolean(),
                ToggleColumn::make('is_active')->label('Active'),
                TextColumn::make('issued_certificates_count')->counts('issuedCertificates')->label('Issued')->numeric()->alignEnd(),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(CertificateType::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    static::previewPdfAction(),
                    static::makeDefaultAction(),
                    static::duplicateAction(),
                    DeleteAction::make()
                        ->visible(fn (CertificateTemplate $record): bool => Gate::allows('delete', $record))
                        ->modalDescription('This cannot be undone.'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedSwatch)
            ->emptyStateHeading('No certificate templates yet')
            ->emptyStateDescription('Without a template, certificates use the built-in Classic design. Start from the template gallery, or upload your own design and place the names on it.')
            ->emptyStateActions([static::galleryAction(), CreateAction::make()->label('Blank template')->color('gray')]);
    }

    public static function previewPdfAction(): Action
    {
        return Action::make('previewPdf')
            ->label('Preview PDF')
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color('gray')
            ->url(fn (CertificateTemplate $record): string => route('certificates.templates.preview', $record))
            ->openUrlInNewTab();
    }

    public static function makeDefaultAction(): Action
    {
        return Action::make('makeDefault')
            ->label('Make default')
            ->icon(Heroicon::OutlinedStar)
            ->visible(fn (CertificateTemplate $record): bool => ! $record->is_default && Gate::allows('update', $record))
            ->action(function (CertificateTemplate $record): void {
                $record->update(['is_default' => true, 'is_active' => true]);

                Notification::make()->success()->title($record->name.' is now the default '.mb_strtolower($record->type->getLabel()).' template')->send();
            });
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Duplicate')
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->visible(fn (): bool => Gate::allows('create', CertificateTemplate::class))
            ->action(function (CertificateTemplate $record, LivewireComponent $livewire): void {
                $copy = CertificateTemplate::query()->whereKey($record->getKey())->firstOrFail()->replicate(['is_default']);
                $copy->name = Str::limit($record->name, 110, '').' (copy)';
                $copy->is_default = false;

                if (filled($record->background) && Storage::disk('public')->exists($record->background)) {
                    $path = 'certificates/backgrounds/'.Str::random(40).'.'.pathinfo($record->background, PATHINFO_EXTENSION);
                    Storage::disk('public')->copy($record->background, $path);
                    $copy->background = $path;
                }

                $copy->save();

                Notification::make()->success()->title('Template duplicated')->send();
                $livewire->redirect(static::getUrl('edit', ['record' => $copy]));
            });
    }

    /**
     * The template gallery: choose a ready-made design and continue in the designer.
     */
    public static function galleryAction(): Action
    {
        return Action::make('gallery')
            ->label('Template gallery')
            ->icon(Heroicon::OutlinedSquares2x2)
            ->visible(fn (): bool => Gate::allows('create', CertificateTemplate::class))
            ->modalHeading('Template gallery')
            ->modalDescription('Pick a design to start from. It becomes your own template: every text, position, colour and the background can be changed afterwards.')
            ->modalWidth(Width::SevenExtraLarge)
            ->modalSubmitActionLabel('Use this design')
            ->schema([
                Grid::make(['default' => 1, 'md' => 3])->schema([
                    Select::make('type')->label('Certificate type')->options(CertificateType::class)
                        ->default(CertificateType::Participation->value)->required()->selectablePlaceholder(false)->live()
                        ->helperText('Sets the wording; you can edit it later.'),
                    Toggle::make('brand_colours')->label('Use our brand colours')->default(true)->live()->inline(false)
                        ->helperText('Recolours each design with the colours from Settings → Branding.'),
                    Toggle::make('is_default')->label('Make it the default for this type')->inline(false)
                        ->helperText('Used for every event that has not picked another template.'),
                ]),
                ViewField::make('preset')
                    ->label('Design')
                    ->view('filament.certificates.gallery')
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || ! app(CertificatePresets::class)->has($value)) {
                            $fail('Choose one of the designs.');
                        }
                    })
                    ->validationMessages(['required' => 'Choose a design to continue.'])
                    ->viewData(fn (Get $get): array => [
                        'designs' => static::galleryDesigns(self::certificateType($get('type')), (bool) $get('brand_colours')),
                    ]),
            ])
            ->action(function (array $data, LivewireComponent $livewire): void {
                $type = self::certificateType($data['type'] ?? null);
                $template = app(CertificatePresets::class)->createTemplate($data['preset'], $type, (bool) ($data['brand_colours'] ?? false), [
                    'is_default' => (bool) ($data['is_default'] ?? false),
                ]);

                Notification::make()->success()->title('Template created from the gallery')->body('Adjust the text and positions, then save.')->send();
                $livewire->redirect(static::getUrl('edit', ['record' => $template]));
            });
    }

    private static function certificateType(mixed $state): CertificateType
    {
        return $state instanceof CertificateType ? $state : (CertificateType::tryFrom(FormData::textOf($state)) ?? CertificateType::Participation);
    }

    /**
     * Gallery designs laid out with sample values, ready for the preview cards.
     *
     * @return list<array{key: string, name: string, description: string, recolourable: bool, backgroundUrl: string, boxes: list<array<string, mixed>>, qrBox: array{x: float, y: float, size: float}|null}>
     */
    public static function galleryDesigns(CertificateType $type, bool $brandColours): array
    {
        $presets = app(CertificatePresets::class);
        $layout = app(CertificateLayout::class);
        $samples = app(CertificateVariables::class)->samples();
        $branding = app(BrandingSettings::class);
        $version = substr(md5($branding->primary_color.$branding->accent_color), 0, 8);

        return array_values(collect($presets->all())
            ->map(fn (array $preset, string $key): array => [
                'key' => $key,
                'name' => $preset['name'],
                'description' => $preset['description'],
                'recolourable' => $presets->isRecolourable($key),
                'backgroundUrl' => route('certificates.presets.thumbnail', $brandColours && $presets->isRecolourable($key)
                    ? ['preset' => $key, 'brand' => 1, 'v' => $version]
                    : ['preset' => $key]),
                'boxes' => $layout->boxes($presets->fields($key, $type, $brandColours), $samples),
                'qrBox' => $layout->qr($presets->qr($key)),
            ])
            ->all());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificateTemplates::route('/'),
            'create' => CreateCertificateTemplate::route('/create'),
            'edit' => EditCertificateTemplate::route('/{record}/edit'),
        ];
    }
}
