<?php

namespace App\Filament\Resources\Departments;

use App\Filament\Resources\Departments\Pages\ManageDepartments;
use App\Models\Department;
use App\Models\User;
use App\Settings\SymposiumSettings;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Throwable;
use UnitEnum;

/**
 * Departments taking part in a multi-department symposium. Only shown when that mode is on.
 */
class DepartmentResource extends Resource
{
    protected static ?string $model = Department::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 0;

    protected static ?string $recordTitleAttribute = 'name';

    public static function isMultiDepartment(): bool
    {
        try {
            return app(SymposiumSettings::class)->multi_department;
        } catch (Throwable) {
            return false;
        }
    }

    public static function canAccess(): bool
    {
        return static::isMultiDepartment() && parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Department')
                ->description('Shown on the website as its own page, and used to group events.')
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')->required()->maxLength(150)->placeholder('e.g. Computer Science and Engineering'),
                    TextInput::make('short_name')->label('Short name')->required()->maxLength(20)->placeholder('e.g. CSE')
                        ->dehydrateStateUsing(fn (?string $state): string => strtoupper((string) $state)),
                    ColorPicker::make('color')->hex()->rule('regex:/^#[0-9a-fA-F]{6}$/'),
                    FileUpload::make('logo')->image()->disk('public')->directory('departments')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])->maxSize(2048),
                    Textarea::make('description')->rows(3)->maxLength(2000)->columnSpanFull(),
                    TextInput::make('head_name')->label('Head of department')->maxLength(150),
                    TextInput::make('contact_email')->email()->maxLength(150),
                    TextInput::make('contact_phone')->tel()->maxLength(20),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                ]),
            Section::make('Department admins')
                ->description('Department admins manage every event of this department: registrations, papers, coordinators and payments. Give them the “Department Admin” role under Users & access.')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->columnSpanFull()
                ->visible(fn (): bool => (bool) auth()->user()?->can('departments.manage'))
                ->schema([
                    Select::make('users')
                        ->hiddenLabel()
                        ->relationship('users', 'name', fn (Builder $query) => $query->whereHas('roles.permissions', fn (Builder $p) => $p->where('name', 'panel.access')))
                        ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name.' · '.$record->email)
                        ->multiple()
                        ->searchable()
                        ->preload(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ColorColumn::make('color')->label('')->width('1%'),
                ImageColumn::make('logo')->disk('public')->imageHeight(32)->circular()->toggleable(),
                TextColumn::make('name')->searchable()->sortable()->weight(FontWeight::Medium)
                    ->description(fn (Department $record): ?string => $record->head_name),
                TextColumn::make('short_name')->label('Code')->badge()->color('gray')->searchable(),
                TextColumn::make('events_count')->counts('events')->label('Events')->alignEnd()->sortable(),
                TextColumn::make('users_count')->counts('users')->label('Admins')->alignEnd()->sortable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()
                        ->visible(fn (Department $record): bool => Gate::allows('delete', $record))
                        ->modalDescription('Only departments without events can be deleted.'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedBuildingLibrary)
            ->emptyStateHeading('No departments yet')
            ->emptyStateDescription('Add the departments taking part, then assign events and department admins to them.')
            ->emptyStateActions([
                CreateAction::make()->label('New department'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDepartments::route('/'),
        ];
    }
}
