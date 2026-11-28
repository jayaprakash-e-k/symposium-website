<?php

namespace App\Notifications;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Branded password-reset e-mail (replaces Laravel's default notification).
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(#[\SensitiveParameter] public string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): ResetPasswordMail
    {
        return (new ResetPasswordMail($notifiable, $this->token))->to($notifiable->email, $notifiable->name);
    }
}
