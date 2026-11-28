<?php

namespace App\Mail;

use App\Models\User;
use App\Services\OneTimeCodeService;

/**
 * One-time code for staff who use e-mail codes as their two-factor method.
 */
class TwoFactorCodeMail extends BrandedMailable
{
    public function __construct(public User $user, public string $code, public int $minutes = OneTimeCodeService::TTL_MINUTES) {}

    public function templateKey(): string
    {
        return 'auth.two_factor_code';
    }

    protected function recipient(): array
    {
        return [$this->user->name, $this->user->email];
    }

    protected function templateVariables(): array
    {
        $minutes = (string) $this->minutes;

        return [
            'code' => $this->code,
            'expires_minutes' => $minutes,
            'code_box' => $this->blocks()->highlight(__('Your code'), $this->code, __('This code expires in :minutes minutes.', ['minutes' => $minutes]), 'brand', true),
        ];
    }
}
