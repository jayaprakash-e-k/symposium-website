<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Settings\SecuritySettings;
use App\Support\PermissionRegistry;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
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
use Illuminate\Support\Str;
use SensitiveParameter;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    // Staff two-factor authentication: the secret and the hashed recovery codes are encrypted at rest.
    use InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery {
        InteractsWithAppAuthentication::saveAppAuthenticationSecret as private storeAppAuthenticationSecret;
    }

    // Optional second method: a one-time code e-mailed at sign-in.
    use InteractsWithEmailAuthentication {
        InteractsWithEmailAuthentication::toggleEmailAuthentication as private storeEmailAuthentication;
    }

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
        'app_authentication_secret' => null,
        'app_authentication_recovery_codes' => null,
        'has_email_authentication' => false,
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

    /**
     * @return HasOne<Participant, $this>
     */
    public function participant(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    /**
     * @return HasOne<Coordinator, $this>
     */
    public function coordinator(): HasOne
    {
        return $this->hasOne(Coordinator::class);
    }

    /**
     * Departments this staff member administers (multi-department mode).
     *
     * @return BelongsToMany<Department, $this, DepartmentUser>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->using(DepartmentUser::class)->withTimestamps();
    }

    /**
     * @return HasMany<OneTimeCode, $this>
     */
    public function oneTimeCodes(): HasMany
    {
        return $this->hasMany(OneTimeCode::class);
    }

    /**
     * Enabling, changing or removing two-factor authentication rotates the "remember me" token, so
     * a remember cookie issued before the change can no longer skip the sign-in challenge.
     */
    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->setRememberToken(Str::random(60));

        $this->storeAppAuthenticationSecret($secret);
    }

    /**
     * Turning e-mail codes on or off also rotates the "remember me" token.
     */
    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->setRememberToken(Str::random(60));

        $this->storeEmailAuthentication($condition);
    }

    public function hasAppTwoFactor(): bool
    {
        return filled($this->getAppAuthenticationSecret());
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->hasAppTwoFactor() || $this->hasEmailAuthentication();
    }

    /**
     * Remove every two-factor method (used when someone loses access to them).
     */
    public function resetTwoFactor(): void
    {
        $this->forceFill([
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
            'has_email_authentication' => false,
        ]);
        $this->setRememberToken(Str::random(60));
        $this->saveQuietly();
    }

    /**
     * Staff in the roles chosen under Settings → Security (or the REQUIRE_TWO_FACTOR_ROLES override) must use 2FA.
     */
    public function mustUseTwoFactor(): bool
    {
        $roles = SecuritySettings::twoFactorRequiredRoles();

        return $roles !== [] && $this->isStaff() && $this->hasAnyRole($roles);
    }

    /**
     * The names of this user's roles.
     *
     * @return list<string>
     */
    public function roleNames(): array
    {
        $names = [];

        foreach ($this->roles as $role) {
            if ($role instanceof Role) {
                $names[] = $role->name;
            }
        }

        return $names;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(app(PermissionRegistry::class)->superAdminRole());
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

        return $ids === null || $ids->contains($event instanceof Event ? $event->id : $event);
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

    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
