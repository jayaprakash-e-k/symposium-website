<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Support\FormData;
use App\Support\PermissionRegistry;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $slug = 'roles';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Users & access';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('guard_name', PermissionRegistry::GUARD)
            ->withCount('permissions');
    }

    public static function registry(): PermissionRegistry
    {
        return app(PermissionRegistry::class);
    }

    public static function label(Role $role): string
    {
        return FormData::textOf(config("permissions.roles.{$role->name}.label"), str($role->name)->headline()->toString());
    }

    public static function isSuperAdmin(?Role $role): bool
    {
        return $role?->name === static::registry()->superAdminRole();
    }

    public static function usersCount(Role $role): int
    {
        return DB::table(FormData::textOf(config('permission.table_names.model_has_roles'), 'model_has_roles'))->where('role_id', $role->getKey())->count();
    }

    /**
     * Form field name holding the selected permissions of one group.
     */
    public static function groupField(string $group): string
    {
        return 'permissions_'.$group;
    }

    public static function form(Schema $schema): Schema
    {
        $registry = static::registry();

        return $schema->components([
            Section::make('Role')
                ->description('System roles come from config/permissions.php: their name is fixed, but their permissions can be changed.')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')
                        ->label('Role key')
                        ->required()
                        ->maxLength(60)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->validationMessages(['regex' => 'Use lowercase letters, numbers and dashes, e.g. "help-desk".'])
                        ->unique(table: 'roles', column: 'name', ignoreRecord: true)
                        ->disabled(fn (?Role $record): bool => $record !== null && $registry->isSystemRole($record->name))
                        ->helperText('Used internally. Example: help-desk'),
                    Textarea::make('description')->rows(2)->maxLength(500)
                        ->placeholder('What is this role for?'),
                ]),
            ...$registry->grouped()->map(fn (array $group, string $key) => Section::make($group['label'])
                ->description($group['description'])
                ->icon($group['icon'])
                ->collapsible()
                ->compact()
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make(static::groupField($key))
                        ->hiddenLabel()
                        ->options(collect($group['permissions'])->map(fn (array $p): string => $p['label'])->all())
                        ->descriptions(collect($group['permissions'])->map(fn (array $p): string => $p['description'])->all())
                        ->bulkToggleable()
                        ->gridDirection('row')
                        ->columns(2),
                ]))->values()->all(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $registry = static::registry();

        return $schema->components([
            Section::make('Role')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('label')->label('Role')->state(fn (Role $record): string => static::label($record))->weight('medium'),
                TextEntry::make('name')->label('Key')->fontFamily('mono')->copyable(),
                TextEntry::make('users')->label('Users')->state(fn (Role $record): int => static::usersCount($record)),
                TextEntry::make('description')->columnSpanFull()->placeholder('—'),
            ]),
            Section::make('Permissions')
                ->description(fn (Role $record): string => static::isSuperAdmin($record)
                    ? 'Super admins implicitly have every permission, including ones added later.'
                    : 'Permissions granted to this role, by area.')
                ->columnSpanFull()
                ->schema($registry->grouped()->map(fn (array $group, string $key) => TextEntry::make(static::groupField($key))
                    ->label($group['label'])
                    ->state(fn (Role $record): array => static::isSuperAdmin($record)
                        ? ['All']
                        : collect($group['permissions'])->keys()
                            ->filter(fn (string $permission): bool => $record->hasPermissionTo($permission))
                            ->map(fn (string $permission): string => $group['permissions'][$permission]['label'])
                            ->values()->all())
                    ->badge()
                    ->color(fn (Role $record): string => static::isSuperAdmin($record) ? 'danger' : 'primary')
                    ->placeholder('None'))->values()->all())
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('is_system', 'desc')
            ->columns([
                TextColumn::make('label')->label('Role')
                    ->state(fn (Role $record): string => static::label($record))
                    ->description(fn (Role $record): string => $record->name)
                    ->weight('medium')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('name', 'like', "%{$search}%")),
                TextColumn::make('description')->wrap()->limit(90)->placeholder('—')->color('gray'),
                TextColumn::make('users_count')->label('Users')
                    ->state(fn (Role $record): int => static::usersCount($record))->alignEnd(),
                TextColumn::make('permissions_count')->label('Permissions')->alignEnd()
                    ->formatStateUsing(fn (Role $record, int $state): string => static::isSuperAdmin($record) ? 'All' : (string) $state),
                IconColumn::make('is_system')->label('System')->boolean()
                    ->trueIcon(Heroicon::OutlinedLockClosed)->falseIcon(Heroicon::OutlinedMinus)
                    ->tooltip(fn (Role $record): ?string => $record->getAttribute('is_system') ? 'Built-in role – cannot be deleted' : null),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->modalDescription('The role is removed. This cannot be undone.'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedShieldCheck)
            ->emptyStateHeading('No roles')
            ->emptyStateDescription('Run php artisan permissions:sync to create the default roles.')
            ->emptyStateActions([CreateAction::make()->label('New role')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
