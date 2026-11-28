<?php

namespace App\Mail;

use App\Models\User;
use App\Support\FormData;

class CoordinatorInvitationMail extends BrandedMailable
{
    public function __construct(public User $user, #[\SensitiveParameter] public string $token) {}

    public function templateKey(): string
    {
        return 'staff.coordinator_invitation';
    }

    protected function recipient(): array
    {
        return [$this->user->name, $this->user->email];
    }

    protected function templateVariables(): array
    {
        $this->user->loadMissing('coordinator.events');
        $events = $this->user->coordinator?->events->pluck('name') ?? collect();

        $responsibility = $this->user->can('events.manage_all')
            ? __('All events (overall coordinator)')
            : ($events->isNotEmpty() ? $events->implode(', ') : __('To be assigned'));

        return [
            'action_url' => route('password.reset', ['token' => $this->token, 'email' => $this->user->email]),
            'panel_url' => url('/admin'),
            'responsibility' => $responsibility,
            'expires_minutes' => FormData::textOf(config('auth.passwords.'.FormData::textOf(config('auth.defaults.passwords'), 'users').'.expire'), '60'),
            'details_table' => $this->blocks()->infoTable([
                __('Login email') => $this->user->email,
                __('Responsibility') => $responsibility,
                __('Panel') => url('/admin'),
            ]),
        ];
    }
}
