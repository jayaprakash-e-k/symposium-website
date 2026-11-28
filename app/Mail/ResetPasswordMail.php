<?php

namespace App\Mail;

use App\Models\User;

class ResetPasswordMail extends BrandedMailable
{
    public function __construct(public User $user, #[\SensitiveParameter] public string $token) {}

    public function templateKey(): string
    {
        return 'auth.password_reset';
    }

    protected function recipient(): array
    {
        return [$this->user->name, $this->user->email];
    }

    protected function templateVariables(): array
    {
        return [
            'action_url' => route('password.reset', ['token' => $this->token, 'email' => $this->user->email]),
            'expires_minutes' => (string) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60),
        ];
    }
}
