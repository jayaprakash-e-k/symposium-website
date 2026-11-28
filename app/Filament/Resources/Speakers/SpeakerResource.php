<?php

namespace App\Filament\Resources\Speakers;

use App\Filament\Resources\Speakers\Pages\ManageSpeakers;
use App\Models\Speaker;
use App\Models\Sponsor;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class SpeakerResource extends Resource
{
    protected static ?string $model = Speaker::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Speakers & guests';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(150),
            TextInput::make('designation')->maxLength(150)->placeholder('e.g. Principal Engineer'),
            TextInput::make('organisation')->maxLength(150),
            TextInput::make('profile_url')->label('Profile link')->url()->maxLength(500)->rule('starts_with:https://'),
            FileUpload::make('photo')->image()->disk('public')->directory('speakers')->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->rule('mimes:jpg,jpeg,png,webp')
                ->maxSize(2048)->imageEditor()->imageCropAspectRatio('1:1')->columnSpanFull(),
            TextInput::make('talk_title')->label('Talk / session title')->maxLength(200),
            DateTimePicker::make('talk_at')->label('Session time')->seconds(false)->native(false),
            Textarea::make('bio')->rows(4)->maxLength(3000)->columnSpanFull(),
            Toggle::make('is_published')->label('Show on website')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo')->disk('public')->imageHeight(40)->circular(),
                TextColumn::make('name')->searchable()->weight(FontWeight::Medium)
                    ->description(fn (Speaker $record): string => trim(implode(' · ', array_filter([$record->designation, $record->organisation])))),
                TextColumn::make('talk_title')->label('Session')->placeholder('—')->limit(40)->toggleable(),
                TextColumn::make('talk_at')->label('When')->dateTime('d M, h:i A')->placeholder('—')->sortable(),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->filters([TernaryFilter::make('is_published')->label('Published')])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->after(fn (Speaker $record) => static::deleteReplacedFile($record, 'photo')),
                    DeleteAction::make()->after(fn (Speaker $record) => filled($record->photo) && Storage::disk('public')->delete($record->photo)),
                ]),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedMicrophone)
            ->emptyStateHeading('No speakers yet')
            ->emptyStateDescription('Chief guests and speakers appear in their own section on the home page.')
            ->emptyStateActions([CreateAction::make()->label('Add speaker')]);
    }

    public static function deleteReplacedFile(Speaker|Sponsor $record, string $attribute): void
    {
        $original = $record->getOriginal($attribute);

        if ($record->wasChanged($attribute) && is_string($original) && $original !== '') {
            Storage::disk('public')->delete($original);
        }
    }

    public static function getPages(): array
    {
        return ['index' => ManageSpeakers::route('/')];
    }
}
