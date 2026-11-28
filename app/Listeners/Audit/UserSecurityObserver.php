<?php

namespace App\Listeners\Audit;

use App\Models\User;
use App\Support\AuditLogger;

/**
 * Security-relevant changes to user accounts: password and two-factor methods. Only the fact that
 * something changed is recorded, never the values.
 */
class UserSecurityObserver
{
    public function updated(User $user): void
    {
        if ($user->wasChanged('password')) {
            AuditLogger::log(AuditLogger::LOG_SECURITY, 'password_changed', 'Password changed', $user);
        }

        if ($user->wasChanged('app_authentication_secret')) {
            $enabled = filled($user->getRawOriginal('app_authentication_secret')) === false && filled($user->getAttributes()['app_authentication_secret'] ?? null);
            $disabled = blank($user->getAttributes()['app_authentication_secret'] ?? null);

            match (true) {
                $disabled => AuditLogger::log(AuditLogger::LOG_SECURITY, 'two_factor_disabled', 'Authenticator app removed', $user),
                $enabled => AuditLogger::log(AuditLogger::LOG_SECURITY, 'two_factor_enabled', 'Authenticator app set up', $user),
                default => AuditLogger::log(AuditLogger::LOG_SECURITY, 'two_factor_changed', 'Authenticator app changed', $user),
            };
        } elseif ($user->wasChanged('app_authentication_recovery_codes') && filled($user->getAttributes()['app_authentication_recovery_codes'] ?? null)) {
            AuditLogger::log(AuditLogger::LOG_SECURITY, 'recovery_codes_changed', 'Recovery codes regenerated or used', $user);
        }

        if ($user->wasChanged('has_email_authentication')) {
            $user->hasEmailAuthentication()
                ? AuditLogger::log(AuditLogger::LOG_SECURITY, 'email_two_factor_enabled', 'E-mail codes turned on for sign-in', $user)
                : AuditLogger::log(AuditLogger::LOG_SECURITY, 'email_two_factor_disabled', 'E-mail codes turned off for sign-in', $user);
        }
    }
}
