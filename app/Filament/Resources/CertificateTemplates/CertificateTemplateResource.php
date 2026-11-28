<?php

namespace App\Filament\Resources\CertificateTemplates;

use App\Enums\CertificateType;
use App\Filament\Resources\CertificateTemplates\Pages\CreateCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\EditCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\ListCertificateTemplates;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Support\DepartmentScope;
use App\Models\CertificateTemplate;
use App\Services\Certificates\CertificateFonts;
use App\Services\Certificates\CertificateLayout;
use App\Services\Certificates\CertificateVariables;
use App\Support\Branding;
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
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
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
                    Section::make('Verification QR code')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->description('Links to the public verification page for this certificate.')
                        ->columns(4)
                        ->schema([
                            Toggle::make('qr.enabled')->label('Print QR code')->default(true)->live()->columnSpanFull(),
                            static::millimetres('qr.x_mm', 'X (mm)', 'width', 255)->visible(fn (Get $get): bool => (bool) $get('qr.enabled')),
                            static::millimetres('qr.y_mm', 'Y (mm)', 'height', 168)->visible(fn (Get $get): bool => (bool) $get('qr.enabled')),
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
     * @return array<int, mixed>
     */
    public static function fieldSchema(): array
    {
        return [
            Grid::make(6)->schema([
                TextInput::make('content')->label('Text')->required()->maxLength(300)->columnSpanFull()
                    ->placeholder('{{ participant.name }}')
                    ->live(debounce: 500)
                    ->rule(static::knownVariablesRule()),
                static::millimetres('x_mm', 'X (mm)', 'width', 20),
                static::millimetres('y_mm', 'Y (mm)', 'height', 90),
                static::millimetres('width_mm', 'Width (mm)', 'width', 257)->minValue(5),
                TextInput::make('size_pt')->label('Size (pt)')->numeric()->minValue(4)->maxValue(120)->default(16)->required()->live(debounce: 500),
                Select::make('font')->options(CertificateFonts::options())->default('serif')->required()->selectablePlaceholder(false)->live()->columnSpan(2),
                ColorPicker::make('color')->hex()->default('#111827')->required()->rule('regex:/^#[0-9a-fA-F]{6}$/')->live(debounce: 500)->columnSpan(2),
                ToggleButtons::make('align')->options(['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'])
                    ->icons(['left' => Heroicon::Bars3BottomLeft, 'center' => Heroicon::Bars3, 'right' => Heroicon::Bars3BottomRight])
                    ->default('center')->inline()->grouped()->required()->live()->columnSpan(2),
                Toggle::make('bold')->inline(false)->live(),
                Toggle::make('italic')->inline(false)->live(),
                Toggle::make('uppercase')->label('CAPS')->inline(false)->live(),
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
            $orientation = str_starts_with($name, 'qr.') ? $get('orientation') : $get('../../orientation');
            [$width, $height] = CertificateTemplate::pageSizeFor($orientation);

            return $axis === 'width' ? $width : $height;
        };

        return TextInput::make($name)->label($label)->numeric()->required()->default($default)
            ->minValue(0)->maxValue($limit)->live(debounce: 500);
    }

    public static function knownVariablesRule(): Closure
    {
        return fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            $unknown = app(CertificateVariables::class)->unknown((string) $value);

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
        $field = fn (string $content, float $y, float $size, string $font = 'sans', bool $bold = false, string $color = '#374151', bool $uppercase = false): array => [
            'content' => $content, 'x_mm' => 20, 'y_mm' => $y, 'width_mm' => 257, 'font' => $font, 'size_pt' => $size,
            'bold' => $bold, 'italic' => false, 'color' => $color, 'align' => 'center', 'uppercase' => $uppercase,
        ];

        return [
            $field('{{ college.name }}', 22, 14, 'sans', true, '#111827'),
            $field('{{ symposium.full_name }}', 30, 11),
            $field('Certificate of Participation', 52, 30, 'serif', true, '#111827', true),
            $field('This is proudly presented to', 72, 11, 'sans', false, '#6b7280', true),
            $field('{{ participant.name }}', 84, 30, 'serif', true, '#111827'),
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

        [$backgroundUrl, $pending] = static::backgroundPreviewUrl($get('background'));

        return [
            'pageWidth' => $width,
            'pageHeight' => $height,
            'backgroundUrl' => $backgroundUrl,
            'hasUnsavedUpload' => $pending,
            'boxes' => $layout->boxes(array_values((array) ($get('fields') ?? [])), app(CertificateVariables::class)->samples(), $orientation),
            'qrBox' => $layout->qr((array) ($get('qr') ?? []), $orientation),
        ];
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

        $data['fields'] = collect((array) ($data['fields'] ?? []))
            ->values()
            ->map(fn (array $field): array => [
                'content' => trim((string) ($field['content'] ?? '')),
                'x_mm' => $number($field['x_mm'] ?? 0),
                'y_mm' => $number($field['y_mm'] ?? 0),
                'width_mm' => $number($field['width_mm'] ?? 100, 100),
                'font' => array_key_exists($field['font'] ?? '', CertificateFonts::FONTS) ? $field['font'] : 'sans',
                'size_pt' => $number($field['size_pt'] ?? 14, 14),
                'bold' => (bool) ($field['bold'] ?? false),
                'italic' => (bool) ($field['italic'] ?? false),
                'color' => Branding::color($field['color'] ?? null, '#111827'),
                'align' => in_array($field['align'] ?? null, ['left', 'center', 'right'], true) ? $field['align'] : 'left',
                'uppercase' => (bool) ($field['uppercase'] ?? false),
            ])
            ->all();

        $qr = (array) ($data['qr'] ?? []);
        $data['qr'] = [
            'enabled' => (bool) ($qr['enabled'] ?? false),
            'x_mm' => $number($qr['x_mm'] ?? 0),
            'y_mm' => $number($qr['y_mm'] ?? 0),
            'size_mm' => $number($qr['size_mm'] ?? 26, 26),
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
            ->emptyStateDescription('Without a template, certificates use the built-in Classic design. Upload your own design and place the names on it.')
            ->emptyStateActions([CreateAction::make()->label('New template')]);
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
            ->action(function (CertificateTemplate $record, mixed $livewire): void {
                $copy = CertificateTemplate::query()->findOrFail($record->getKey())->replicate(['is_default']);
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

    public static function getPages(): array
    {
        return [
            'index' => ListCertificateTemplates::route('/'),
            'create' => CreateCertificateTemplate::route('/create'),
            'edit' => EditCertificateTemplate::route('/{record}/edit'),
        ];
    }
}
