<?php

namespace App\Filament\Resources\GalleryImages;

use App\Enums\GalleryCategory;
use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Models\GalleryImage;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class GalleryImageResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Gallery';

    protected static ?string $modelLabel = 'photo';

    protected static ?string $pluralModelLabel = 'gallery';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            FileUpload::make('path')
                ->label('Image')
                ->image()
                ->disk('public')
                ->directory('gallery')
                ->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->rule('mimes:jpg,jpeg,png,webp')
                ->maxSize(4096)
                ->imageEditor()
                ->required(),
            Select::make('category')->options(GalleryCategory::class)->default(GalleryCategory::Gallery)->required(),
            TextInput::make('caption')->maxLength(200),
            TextInput::make('sort_order')->numeric()->integer()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('path')->label('Image')->disk('public')->imageHeight(64),
                TextColumn::make('caption')->placeholder('—')->searchable(),
                TextColumn::make('category')->badge(),
                TextColumn::make('created_at')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')->options(GalleryCategory::class),
            ])
            ->recordActions([
                EditAction::make()->after(function (GalleryImage $record): void {
                    $original = $record->getOriginal('path');

                    if ($record->wasChanged('path') && is_string($original) && $original !== '') {
                        Storage::disk('public')->delete($original);
                    }
                }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGalleryImages::route('/'),
        ];
    }
}
