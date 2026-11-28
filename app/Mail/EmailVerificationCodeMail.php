<?php

namespace App\Mail;

use App\Models\User;
use App\Services\OneTimeCodeService;

class EmailVerificationCodeMail extends BrandedMailable
{
    public function __construct(public User $user, public string $code) {}

    public function templateKey(): string
    {
        return 'auth.email_verification';
    }

    protected function recipient(): array
    {
        return [$this->user->name, $this->user->email];
    }

    protected function templateVariables(): array
    {
        $minutes = (string) OneTimeCodeService::TTL_MINUTES;

        return [
            'code' => $this->code,
            'expires_minutes' => $minutes,
            'code_box' => $this->blocks()->highlight(__('Your code'), $this->code, __('This code expires in :minutes minutes.', ['minutes' => $minutes]), 'brand', true),
        ];
    }
}
