<?php

namespace App\Notifications;

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * Branded e-mail for Filament's e-mail code (used when staff turn e-mail codes on from their profile).
 */
class TwoFactorCodeNotification extends Notification
{
    public function __construct(
        #[SensitiveParameter]
        public string $code,
        public int $codeExpiryMinutes,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): TwoFactorCodeMail
    {
        return (new TwoFactorCodeMail($notifiable, $this->code, $this->codeExpiryMinutes))->to($notifiable->email, $notifiable->name);
    }
}
