<?php

namespace App\Filament\Resources\Coordinators;

use App\Actions\InviteCoordinator;
use App\Enums\CoordinatorPosition;
use App\Filament\Resources\Coordinators\Pages\CreateCoordinator;
use App\Filament\Resources\Coordinators\Pages\EditCoordinator;
use App\Filament\Resources\Coordinators\Pages\ListCoordinators;
use App\Filament\Support\StaffRoles;
use App\Models\Coordinator;
use App\Models\User;
use App\Support\PermissionRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class CoordinatorResource extends Resource
{
    protected static ?string $model = Coordinator::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user.roles', 'events']);
    }

    /**
     * Fields stored on the coordinator row (shared by create and edit).
     *
     * @return array<int, Field>
     */
    public static function coordinatorFields(): array
    {
        return [
            TextInput::make('identifier')->label('Staff ID / Roll no.')->maxLength(50),
            TextInput::make('department')->maxLength(150),
            Select::make('position')->options(CoordinatorPosition::class)->required()->native(false),
        ];
    }

    /**
     * Staff role for the coordinator's account (stored on the user, handled by the pages).
     */
    public static function roleField(): Select
    {
        return Select::make('role')
            ->label('Role')
            ->options(fn (): array => collect(app(StaffRoles::class)->options(auth()->user()))
                ->except(app(PermissionRegistry::class)->superAdminRole())
                ->all())
            ->default('coordinator')
            ->required()
            ->native(false)
            ->helperText('“Event Coordinator” only sees the events selected below. “Overall Coordinator” sees every event.');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')
                ->description('Login details. The e-mail address cannot be changed here.')
                ->icon(Heroicon::OutlinedUserCircle)
                ->columnSpanFull()
                ->schema([
                    Group::make()->relationship('user')->columns(2)->schema([
                        TextInput::make('name')->required()->maxLength(120),
                        TextInput::make('email')->email()->disabled()->dehydrated(false),
                        TextInput::make('phone')->tel()->regex('/^[6-9][0-9]{9}$/'),
                        Toggle::make('is_active')->label('Account active')->inline(false)
                            ->helperText('Inactive coordinators cannot sign in.'),
                    ]),
                ]),
            Section::make('Coordination')
                ->description('Role and the events this coordinator manages.')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->columns(2)->columnSpanFull()->schema([
                    ...static::coordinatorFields(),
                    static::roleField()->visible(fn (): bool => (bool) auth()->user()?->can('coordinators.update')),
                    Select::make('events')->relationship('events', 'name')->multiple()->preload()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Name')->searchable()->sortable()
                    ->description(fn (Coordinator $record): string => $record->user->email),
                TextColumn::make('user.phone')->label('Phone')->toggleable(),
                TextColumn::make('role')->label('Role')->badge()
                    ->state(fn (Coordinator $record): array => array_map(fn (string $role): string => app(StaffRoles::class)->label($role), $record->user->roleNames())),
                TextColumn::make('position')->badge(),
                TextColumn::make('events.name')->label('Events')->badge()->color('gray')->separator(',')->limitList(3)
                    ->placeholder(fn (Coordinator $record): string => $record->user->can('events.manage_all') ? 'All events' : '—'),
                TextColumn::make('department')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('identifier')->label('ID')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('user.is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('position')->options(CoordinatorPosition::class),
                SelectFilter::make('role')->label('Role')
                    ->options(fn (): array => app(StaffRoles::class)->options(auth()->user()))
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null,
                        fn (Builder $q, string $role) => $q->whereHas('user.roles', fn (Builder $r) => $r->where('name', $role)))),
                SelectFilter::make('events')->relationship('events', 'name')->label('Event'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    static::resendInvitationAction(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedIdentification)
            ->emptyStateHeading('No coordinators yet')
            ->emptyStateDescription('Invite faculty and students to manage events. They receive a link to set their password.')
            ->emptyStateActions([CreateAction::make()->label('Invite coordinator')]);
    }

    public static function resendInvitationAction(): Action
    {
        return Action::make('resendInvitation')
            ->label('Resend invite')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Resend invitation?')
            ->modalDescription(fn (Coordinator $record): string => 'A new set-password link will be e-mailed to '.$record->user->email.'.')
            ->modalSubmitActionLabel('Send invite')
            ->visible(fn (Coordinator $record): bool => Gate::allows('update', $record))
            ->action(function (Coordinator $record, InviteCoordinator $invite): void {
                Gate::authorize('update', $record);
                $invite->sendInvitation($record->user);
                Notification::make()->success()->title('Invitation sent')->send();
            });
    }

    public static function currentRole(User $user): ?string
    {
        return $user->roleNames()[0] ?? null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoordinators::route('/'),
            'create' => CreateCoordinator::route('/create'),
            'edit' => EditCoordinator::route('/{record}/edit'),
        ];
    }
}
