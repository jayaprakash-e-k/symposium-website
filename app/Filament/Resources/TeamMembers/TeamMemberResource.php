<?php

namespace App\Filament\Resources\TeamMembers;

use App\Enums\TeamGroup;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\TeamMembers\Pages\ManageTeamMembers;
use App\Filament\Support\DepartmentScope;
use App\Models\TeamMember;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * People shown on the public Team page (with or without a staff login).
 */
class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Team members';

    protected static ?string $modelLabel = 'team member';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(150),
            TextInput::make('role')->label('Role / title')->maxLength(150)->placeholder('e.g. Convenor, Design lead'),
            Select::make('group')->label('Section on the Team page')->options(TeamGroup::class)->default(TeamGroup::Organising)->required()->native(false),
            Select::make('department_id')->label('Department')->options(fn (): array => DepartmentScope::options())
                ->visible(fn (): bool => DepartmentResource::isMultiDepartment())->searchable()->native(false),
            FileUpload::make('photo')->image()->disk('public')->directory('team')->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->rule('mimes:jpg,jpeg,png,webp')
                ->maxSize(2048)->imageEditor()->imageCropAspectRatio('1:1')->columnSpanFull()
                ->helperText('Square photos look best. JPG, PNG or WebP up to 2 MB.'),
            Textarea::make('bio')->rows(3)->maxLength(500)->columnSpanFull(),
            TextInput::make('email')->email()->maxLength(150),
            TextInput::make('phone')->tel()->maxLength(20),
            TextInput::make('linkedin_url')->label('LinkedIn')->url()->maxLength(500)->rule('starts_with:https://')->placeholder('https://linkedin.com/in/…'),
            TextInput::make('github_url')->label('GitHub')->url()->maxLength(500)->rule('starts_with:https://')->placeholder('https://github.com/…'),
            Toggle::make('is_published')->label('Show on the Team page')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->defaultGroup(Group::make('group')->label('Section')->getTitleFromRecordUsing(fn (TeamMember $record): string => $record->group->getLabel())->orderQueryUsing(fn ($query, string $direction) => $query->orderByRaw(static::groupOrderSql())))
            ->columns([
                ImageColumn::make('photo')->disk('public')->imageHeight(40)->circular(),
                TextColumn::make('name')->searchable()->weight(FontWeight::Medium)
                    ->description(fn (TeamMember $record): ?string => $record->role),
                TextColumn::make('department.short_name')->label('Dept.')->placeholder('—')->toggleable()
                    ->visible(fn (): bool => DepartmentResource::isMultiDepartment()),
                TextColumn::make('user.email')->label('Linked account')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->filters([
                SelectFilter::make('group')->label('Section')->options(TeamGroup::class),
                TernaryFilter::make('is_published')->label('Published'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->after(fn (TeamMember $record) => static::deleteReplacedPhoto($record)),
                    DeleteAction::make()->after(fn (TeamMember $record) => filled($record->photo) && Storage::disk('public')->delete($record->photo)),
                ]),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No team members yet')
            ->emptyStateDescription('Add people manually, or import your coordinators and staff in one go.')
            ->emptyStateActions([CreateAction::make()->label('Add member')]);
    }

    /**
     * Order groups as declared in TeamGroup (constant enum values only, no user input).
     */
    public static function groupOrderSql(): string
    {
        $cases = collect(TeamGroup::cases())->map(fn (TeamGroup $g, int $i): string => "WHEN '{$g->value}' THEN {$i}")->implode(' ');

        return "CASE `group` {$cases} ELSE 99 END";
    }

    public static function deleteReplacedPhoto(TeamMember $record): void
    {
        $original = $record->getOriginal('photo');

        if ($record->wasChanged('photo') && is_string($original) && $original !== '') {
            Storage::disk('public')->delete($original);
        }
    }

    public static function getPages(): array
    {
        return ['index' => ManageTeamMembers::route('/')];
    }
}
