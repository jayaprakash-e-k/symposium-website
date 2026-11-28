<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function participant(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    public function coordinator(): HasOne
    {
        return $this->hasOne(Coordinator::class);
    }

    /**
     * Departments this staff member administers (multi-department mode).
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->withTimestamps();
    }

    public function oneTimeCodes(): HasMany
    {
        return $this->hasMany(OneTimeCode::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(config('permissions.super_admin_role'));
    }

    /**
     * Staff = may use the admin panel (participants never can).
     */
    public function isStaff(): bool
    {
        return $this->can('panel.access');
    }

    public function isParticipant(): bool
    {
        return $this->participant !== null;
    }

    /**
     * Without this permission, staff are limited to the events they are assigned to.
     */
    public function canManageAllEvents(): bool
    {
        return $this->can('events.manage_all');
    }

    /**
     * Event ids this user may manage; null means "all events".
     *
     * @return Collection<int, int>|null
     */
    public function managedEventIds(): ?Collection
    {
        if ($this->canManageAllEvents()) {
            return null;
        }

        return collect()
            ->merge($this->coordinator?->events()->pluck('events.id') ?? [])
            ->merge(Event::query()->whereIn('department_id', $this->departments()->select('departments.id'))->pluck('id'))
            ->unique()
            ->values();
    }

    public function canManageEvent(Event|int $event): bool
    {
        $ids = $this->managedEventIds();

        return $ids === null || $ids->contains($event instanceof Event ? $event->getKey() : $event);
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->can('panel.access');
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
