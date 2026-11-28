<?php

namespace App\Listeners\Audit;

use App\Support\AuditLogger;
use App\Support\FormData;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Sign-in related security events. Failed sign-ins keep only the e-mail that was typed — never
 * the password.
 */
class RecordAuthenticationEvent
{
    public function login(Login $event): void
    {
        $user = $this->model($event->user);

        AuditLogger::log(AuditLogger::LOG_AUTH, 'login', 'Signed in', $user, ['remember' => $event->remember], $user);
    }

    public function failed(Failed $event): void
    {
        $user = $this->model($event->user);

        AuditLogger::log(AuditLogger::LOG_AUTH, 'login_failed', 'Failed sign-in', $user, [
            'email' => Str::limit(mb_strtolower(trim((string) ($event->credentials['email'] ?? ''))), 150, ''),
        ]);
    }

    public function logout(Logout $event): void
    {
        $user = $this->model($event->user);

        if ($user !== null) {
            AuditLogger::log(AuditLogger::LOG_AUTH, 'logout', 'Signed out', $user, [], $user);
        }
    }

    public function lockout(Lockout $event): void
    {
        AuditLogger::log(AuditLogger::LOG_AUTH, 'lockout', 'Too many sign-in attempts', null, [
            'email' => Str::limit(mb_strtolower(trim(FormData::textOf($event->request->input('email')))), 150, ''),
        ]);
    }

    public function passwordReset(PasswordReset $event): void
    {
        $user = $this->model($event->user);

        AuditLogger::log(AuditLogger::LOG_SECURITY, 'password_reset', 'Password reset', $user, [], $user);
    }

    public function twoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        $user = $this->model($event->user);

        AuditLogger::log(AuditLogger::LOG_SECURITY, 'two_factor_failed', 'Wrong two-factor code', $user, [], $user);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'login',
            Failed::class => 'failed',
            Logout::class => 'logout',
            Lockout::class => 'lockout',
            PasswordReset::class => 'passwordReset',
            TwoFactorAuthenticationFailed::class => 'twoFactorFailed',
        ];
    }

    private function model(mixed $user): ?Model
    {
        return $user instanceof Model ? $user : null;
    }
}
