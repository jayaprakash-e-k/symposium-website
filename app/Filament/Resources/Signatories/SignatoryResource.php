<?php

namespace App\Filament\Resources\Signatories;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Signatories\Pages\ManageSignatories;
use App\Filament\Support\DepartmentScope;
use App\Models\Signatory;
use App\Services\Signatures\SignatureImages;
use App\Settings\SignatureSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class SignatoryResource extends Resource
{
    protected static ?string $model = Signatory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencil;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Signatures';

    protected static ?string $modelLabel = 'signatory';

    protected static ?string $pluralModelLabel = 'signatures';

    protected static ?string $slug = 'settings/signatures';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120)->placeholder('Dr. R. Kavitha'),
            TextInput::make('designation')->required()->maxLength(120)->placeholder('Principal'),
            Select::make('department_id')->label('Department')
                ->options(fn (): array => DepartmentScope::options())
                ->placeholder('Whole college')
                ->visible(fn (): bool => DepartmentResource::isMultiDepartment()),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false)
                ->helperText('Inactive signatures are hidden from pickers; documents already issued keep them.'),
            FileUpload::make('signature_path')
                ->label('Signature image')
                ->image()
                ->disk(Signatory::DISK)->directory(Signatory::DIRECTORY)->visibility('private')
                ->acceptedFileTypes(SignatureImages::MIME_TYPES)->rule('mimes:png,jpg,jpeg,webp')
                ->maxSize(2048)
                ->required()
                ->helperText('A scan or photo of the signature on white paper, cropped close. A transparent PNG looks best (about 600 × 200 px). Stored privately; it only appears inside generated PDFs.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('signature')->label('Signature')
                    ->state(fn (Signatory $record): string => route('signatures.image', $record))
                    ->imageHeight(36)->extraImgAttributes(fn (Signatory $record): array => ['class' => 'rounded bg-white p-0.5', 'alt' => 'Signature of '.$record->name]),
                TextColumn::make('name')->searchable()->weight(FontWeight::Medium)->description(fn (Signatory $record): string => $record->designation),
                TextColumn::make('department.short_name')->label('Department')->placeholder('Whole college')
                    ->visible(fn (): bool => DepartmentResource::isMultiDepartment()),
                TextColumn::make('used_on')->label('Signs')->badge()->color('gray')
                    ->state(fn (Signatory $record): array => static::usage($record)),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()->label('Remove')
                        ->modalDescription('The signatory disappears from the lists. Certificates, letters and receipts already issued keep printing this signature.'),
                    RestoreAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedPencil)
            ->emptyStateHeading('No signatures yet')
            ->emptyStateDescription('Add the people who sign certificates, selection letters and receipts, then choose where each one signs.')
            ->emptyStateActions([CreateAction::make()->label('Add signatory')]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Documents this signatory currently signs (from Settings).
     *
     * @return list<string>
     */
    public static function usage(Signatory $signatory): array
    {
        $settings = app(SignatureSettings::class);
        $id = $signatory->getKey();

        return array_values(array_filter([
            in_array($id, array_map('intval', $settings->certificate_signatory_ids), true) ? 'Classic certificate' : null,
            in_array($id, array_map('intval', $settings->letter_signatory_ids), true) ? 'Selection letter' : null,
            (int) $settings->receipt_signatory_id === $id ? 'Receipts' : null,
        ]));
    }

    /**
     * "Where signatures are used": who signs the Classic certificate, selection letters and receipts.
     */
    public static function usageAction(): Action
    {
        $onlyActive = fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            // A plain id (receipt select) or reorderable list items ({id: …}).
            $ids = array_values(array_filter(
                array_map(fn ($item): mixed => is_array($item) ? ($item['id'] ?? null) : $item, (array) $value),
                fn ($id): bool => filled($id),
            ));
            $active = Signatory::query()->active()->whereKey($ids)->count();

            if ($active !== count($ids)) {
                $fail('Choose only active signatories.');
            }
        };

        return Action::make('usage')
            ->label('Where signatures are used')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->authorize(fn (): bool => (bool) auth()->user()?->can('settings.signatures'))
            ->modalDescription('Designed certificate templates choose their own signatures in the template designer.')
            ->fillForm(function (): array {
                $settings = app(SignatureSettings::class);

                return [
                    'certificate_signatory_ids' => array_map('intval', $settings->certificate_signatory_ids),
                    'letter_signatory_ids' => array_map('intval', $settings->letter_signatory_ids),
                    'receipt_signatory_id' => $settings->receipt_signatory_id,
                ];
            })
            ->schema([
                self::orderedSignatories('certificate_signatory_ids', 'Classic certificate', SignatureSettings::MAX_CERTIFICATE, $onlyActive)
                    ->helperText('Up to 4, printed left to right in this order (drag to reorder). Without any, the certificate prints the signature labels from Settings → Symposium.'),
                self::orderedSignatories('letter_signatory_ids', 'Paper selection letter', SignatureSettings::MAX_LETTER, $onlyActive)
                    ->helperText('Up to 2, in this order.'),
                Select::make('receipt_signatory_id')->label('Payment receipts')
                    ->options(fn (): array => Signatory::options())->rule($onlyActive)
                    ->placeholder('No signature'),
            ])
            ->action(function (array $data): void {
                $settings = app(SignatureSettings::class);
                $settings->certificate_signatory_ids = array_values(array_map('intval', array_slice((array) ($data['certificate_signatory_ids'] ?? []), 0, SignatureSettings::MAX_CERTIFICATE)));
                $settings->letter_signatory_ids = array_values(array_map('intval', array_slice((array) ($data['letter_signatory_ids'] ?? []), 0, SignatureSettings::MAX_LETTER)));
                $settings->receipt_signatory_id = filled($data['receipt_signatory_id'] ?? null) ? (int) $data['receipt_signatory_id'] : null;
                $settings->save();

                Notification::make()->success()->title('Signatures updated')->send();
            });
    }

    /**
     * A reorderable list of signatory pickers (the order is the printing order).
     */
    private static function orderedSignatories(string $name, string $label, int $max, Closure $onlyActive): Repeater
    {
        return Repeater::make($name)->label($label)
            ->simple(
                Select::make('id')->label('Signatory')->required()->distinct()
                    ->options(fn (): array => Signatory::options()),
            )
            ->rule($onlyActive)
            ->reorderable()->maxItems($max)->defaultItems(0)
            ->addActionLabel('Add signatory');
    }

    public static function getPages(): array
    {
        return ['index' => ManageSignatories::route('/')];
    }
}
