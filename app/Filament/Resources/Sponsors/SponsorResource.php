<?php

namespace App\Filament\Resources\Sponsors;

use App\Filament\Resources\Speakers\SpeakerResource;
use App\Filament\Resources\Sponsors\Pages\ManageSponsors;
use App\Models\Sponsor;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UnitEnum;

class SponsorResource extends Resource
{
    protected static ?string $model = Sponsor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Sponsors & partners';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return array<string, string>
     */
    public static function tierOptions(): array
    {
        return collect(Sponsor::TIERS)->mapWithKeys(fn (string $tier): array => [$tier => Str::headline($tier).($tier === 'partner' ? '' : ' sponsor')])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(150),
            Select::make('tier')->options(static::tierOptions())->default('partner')->required()->native(false),
            TextInput::make('url')->label('Website')->url()->maxLength(500)->rule('starts_with:https://')->columnSpanFull(),
            FileUpload::make('logo')->image()->disk('public')->directory('sponsors')->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])->maxSize(2048)
                ->helperText('Transparent PNG or SVG works best.')->columnSpanFull(),
            Toggle::make('is_published')->label('Show on website')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('logo')->disk('public')->imageHeight(32),
                TextColumn::make('name')->searchable()->weight(FontWeight::Medium)->description(fn (Sponsor $record): ?string => $record->url),
                TextColumn::make('tier')->badge()->formatStateUsing(fn (string $state): string => static::tierOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'title' => 'warning', 'gold' => 'warning', 'silver' => 'gray', default => 'info',
                    }),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->filters([SelectFilter::make('tier')->options(static::tierOptions())])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->after(fn (Sponsor $record) => SpeakerResource::deleteReplacedFile($record, 'logo')),
                    DeleteAction::make()->after(fn (Sponsor $record) => filled($record->logo) && Storage::disk('public')->delete($record->logo)),
                ]),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedBuildingStorefront)
            ->emptyStateHeading('No sponsors yet')
            ->emptyStateDescription('Sponsors and partners appear in a logo wall on the home page.')
            ->emptyStateActions([CreateAction::make()->label('Add sponsor')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSponsors::route('/')];
    }
}
