<?php

namespace App\Filament\Pages\Settings;

use App\Settings\SecuritySettings;
use App\Support\AuditRetention;
use App\Support\FormData;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\Permission\Models\Role;

class ManageSecurity extends AdminSettingsPage
{
    protected static string $settings = SecuritySettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static ?int $navigationSort = 9;

    protected static string $permission = 'settings.security';

    protected static ?string $slug = 'settings/security';

    protected static ?string $title = 'Security';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Two-factor authentication')
                ->description(fn (): string => SecuritySettings::isOverriddenByEnvironment()
                    ? 'REQUIRE_TWO_FACTOR_ROLES is set in the server\'s .env file, so it currently overrides this list. Remove it from .env to manage the list here.'
                    : 'Staff in these roles must set up an authenticator app or e-mail codes before they can use the admin panel. Everyone else can turn it on from their profile.')
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('two_factor_required_roles')
                        ->label('Roles that must use two-factor authentication')
                        ->options(fn (): array => self::staffRoles())
                        ->nestedRecursiveRules([fn (): In => Rule::in(array_keys(self::staffRoles()))])
                        ->columns(2)
                        ->bulkToggleable(),
                ]),
            Section::make('Audit log')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('activity_log_retention_days')
                        ->label('Keep audit log for')
                        ->suffix('days')
                        ->numeric()->integer()->required()
                        ->minValue(AuditRetention::MIN_DAYS)->maxValue(AuditRetention::MAX_DAYS)
                        ->helperText('Older entries are deleted automatically every night.'),
                ]),
        ]);
    }

    /**
     * Every role except participants (who never use the admin panel).
     *
     * @return array<string, string>
     */
    public static function staffRoles(): array
    {
        $participant = FormData::textOf(config('permissions.participant_role'), 'participant');
        $roles = [];

        foreach (Role::query()->where('name', '!=', $participant)->orderBy('name')->pluck('name') as $name) {
            if (is_string($name)) {
                $roles[$name] = FormData::textOf(config("permissions.roles.{$name}.label"), str($name)->headline()->toString());
            }
        }

        return $roles;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $input = FormData::from($data);
        $data['two_factor_required_roles'] = array_values(array_intersect($input->strings('two_factor_required_roles'), array_keys(self::staffRoles())));
        $data['activity_log_retention_days'] = $input->int('activity_log_retention_days');

        return parent::mutateFormDataBeforeSave($data);
    }
}
