<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Support\StaffRoles;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Mail\TwoFactorResetMail;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\FormData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use UnitEnum;

/**
 * Staff accounts: every user who is not a participant.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Users & access';

    protected static ?string $navigationLabel = 'Staff';

    protected static ?string $modelLabel = 'staff member';

    protected static ?string $pluralModelLabel = 'staff';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereDoesntHave('participant')->with(['roles', 'participant']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')
                ->description('Staff sign in at the shared login page with this e-mail.')
                ->icon(Heroicon::OutlinedUserCircle)
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->maxLength(150)
                        ->unique(table: 'users', column: 'email', ignoreRecord: true),
                    TextInput::make('phone')->tel()->regex('/^[6-9][0-9]{9}$/'),
                    Toggle::make('is_active')->label('Account active')->default(true)->inline(false)
                        ->helperText('Inactive accounts cannot sign in.')
                        ->disabled(fn (?User $record): bool => $record !== null
                            && ($record->is(auth()->user()) || app(StaffRoles::class)->isLastActiveSuperAdmin($record))),
                ]),
            Section::make('Access')
                ->description('Roles decide what this person can do. Manage role permissions under Users & access → Roles.')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->columnSpanFull()->schema([
                    CheckboxList::make('roles')
                        ->hiddenLabel()
                        ->options(fn (): array => app(StaffRoles::class)->options(auth()->user()))
                        ->descriptions(fn (): array => collect(app(StaffRoles::class)->options(auth()->user()))
                            ->map(fn (string $label, string $name): ?string => FormData::from(['v' => config("permissions.roles.{$name}.description")])->nullableString('v'))
                            ->filter()->all())
                        ->columns(2)
                        ->required()
                        ->in(fn (): array => array_keys(app(StaffRoles::class)->options(auth()->user())))
                        ->dehydrated(false),
                ]),
            Section::make('Departments')
                ->description('Staff assigned to a department manage every event of that department (with the permissions their role allows). Usually paired with the “Department Admin” role.')
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->columnSpanFull()
                ->visible(fn (): bool => DepartmentResource::isMultiDepartment() && (bool) auth()->user()?->can('departments.manage'))
                ->schema([
                    Select::make('departments')
                        ->hiddenLabel()
                        ->relationship('departments', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('roles.name')->label('Roles')->badge()
                    ->formatStateUsing(fn (string $state): string => app(StaffRoles::class)->label($state))
                    ->color(fn (string $state): string => FormData::textOf(config("permissions.roles.{$state}.color"), 'gray')),
                TextColumn::make('phone')->toggleable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('two_factor')->label('2FA')->boolean()
                    ->state(fn (User $record): bool => $record->hasTwoFactorEnabled())
                    ->tooltip(fn (User $record): string => collect([
                        $record->hasAppTwoFactor() ? 'Authenticator app' : null,
                        $record->hasEmailAuthentication() ? 'E-mail codes' : null,
                    ])->filter()->implode(' + ') ?: 'Not set up'),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->sortable()->placeholder('Never'),
                TextColumn::make('created_at')->label('Added')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')->label('Role')
                    ->options(fn (): array => app(StaffRoles::class)->options(auth()->user()))
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $q, string $role) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', $role)))),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    static::sendResetLinkAction(),
                    static::resetTwoFactorAction(),
                    DeleteAction::make()
                        ->modalDescription('The account is removed permanently. Coordinator profiles linked to it are removed too.')
                        ->visible(fn (User $record): bool => Gate::allows('delete', $record)
                            && ! app(StaffRoles::class)->isLastActiveSuperAdmin($record)),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('No staff accounts')
            ->emptyStateDescription('Add administrators and coordinators who need the admin panel.')
            ->emptyStateActions([CreateAction::make()->label('Add staff member')]);
    }

    public static function sendResetLinkAction(): Action
    {
        return Action::make('sendResetLink')
            ->label('Send password reset link')
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Send a password reset link?')
            ->modalDescription(fn (User $record): string => 'A secure link to set a new password will be e-mailed to '.$record->email.'.')
            ->modalSubmitActionLabel('Send link')
            ->visible(fn (User $record): bool => Gate::allows('update', $record))
            ->action(function (User $record): void {
                Gate::authorize('update', $record);
                $status = Password::broker()->sendResetLink(['email' => $record->email]);

                $status === Password::RESET_LINK_SENT
                    ? Notification::make()->success()->title('Reset link sent')->send()
                    : Notification::make()->warning()->title('Please wait a minute before sending another link.')->send();
            });
    }

    /**
     * Remove every two-factor method from someone who lost access to them. They are e-mailed a
     * security notice, signed out everywhere, and must set two-factor up again.
     */
    public static function resetTwoFactorAction(): Action
    {
        return Action::make('resetTwoFactor')
            ->label('Reset two-factor')
            ->icon(Heroicon::OutlinedShieldExclamation)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => 'Reset two-factor for '.$record->name.'?')
            ->modalDescription('Their authenticator app, recovery codes and e-mail codes are removed and they are signed out everywhere. They will be asked to set two-factor up again. Only do this after confirming who is asking.')
            ->modalSubmitActionLabel('Reset two-factor')
            ->visible(fn (User $record): bool => static::canResetTwoFactor($record))
            ->action(function (User $record): void {
                abort_unless(static::canResetTwoFactor($record), 403);

                $record->resetTwoFactor();
                $record->oneTimeCodes()->where('purpose', TwoFactorChallengeController::EMAIL_CODE_PURPOSE)->delete();

                if (config('session.driver') === 'database') {
                    DB::table(FormData::textOf(config('session.table'), 'sessions'))->where('user_id', $record->getKey())->delete();
                }

                AuditLogger::log(AuditLogger::LOG_SECURITY, 'two_factor_reset', 'Two-factor reset by an administrator', $record, [
                    'label' => $record->email,
                ]);

                Mail::to($record->email, $record->name)->send(new TwoFactorResetMail($record, (string) auth()->user()?->name, CarbonImmutable::now()));

                Notification::make()->success()->title('Two-factor reset')->body($record->name.' has been e-mailed a security notice.')->send();
            });
    }

    public static function canResetTwoFactor(User $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->can('users.reset_two_factor')
            && ! $record->is($user)
            && ! $record->isParticipant()
            && $record->hasTwoFactorEnabled();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
