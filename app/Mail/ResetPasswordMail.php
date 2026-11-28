<?php

namespace App\Mail;

use App\Models\User;
use App\Support\FormData;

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
            'expires_minutes' => FormData::textOf(config('auth.passwords.'.FormData::textOf(config('auth.defaults.passwords'), 'users').'.expire'), '60'),
        ];
    }
}
