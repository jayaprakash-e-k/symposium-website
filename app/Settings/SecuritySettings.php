<?php

namespace App\Settings;

use App\Support\FormData;
use Spatie\LaravelSettings\Settings;
use Throwable;

class SecuritySettings extends Settings
{
    /** @var list<string> Staff in these roles must set up two-factor authentication. */
    public array $two_factor_required_roles;

    /** Audit log entries older than this are deleted by the daily clean-up. */
    public int $activity_log_retention_days;

    public static function group(): string
    {
        return 'security';
    }

    /**
     * Roles that must use two-factor authentication. REQUIRE_TWO_FACTOR_ROLES in .env (when present)
     * overrides the setting; an empty value there turns enforcement off.
     *
     * @return list<string>
     */
    public static function twoFactorRequiredRoles(): array
    {
        $override = config('symposium.require_two_factor_roles');

        if (is_array($override)) {
            return FormData::from(['roles' => $override])->strings('roles');
        }

        try {
            return array_values(array_filter(app(self::class)->two_factor_required_roles, 'is_string'));
        } catch (Throwable) {
            return ['super-admin', 'admin'];
        }
    }

    public static function isOverriddenByEnvironment(): bool
    {
        return is_array(config('symposium.require_two_factor_roles'));
    }
}
