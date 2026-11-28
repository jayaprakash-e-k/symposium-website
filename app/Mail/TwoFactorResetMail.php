<?php

namespace App\Mail;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Security notice: an administrator removed the recipient's two-factor methods.
 */
class TwoFactorResetMail extends BrandedMailable
{
    public function __construct(public User $user, public string $resetBy, public CarbonImmutable $resetAt) {}

    public function templateKey(): string
    {
        return 'security.two_factor_reset';
    }

    protected function recipient(): array
    {
        return [$this->user->name, $this->user->email];
    }

    protected function templateVariables(): array
    {
        return [
            'reset_by' => $this->resetBy,
            'reset_at' => $this->dateTime($this->resetAt),
        ];
    }
}
