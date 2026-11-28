<?php

namespace App\Models;

use App\Enums\EventCategory;
use App\Enums\FeeMode;
use App\Enums\RegistrationStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property-read int $unnotified_count Results not yet e-mailed (only when loaded with withCount('results as unnotified_count')).
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'category',
        'department_id',
        'department',
        'description',
        'rules',
        'venue',
        'starts_at',
        'ends_at',
        'is_team',
        'min_team_size',
        'max_team_size',
        'fee',
        'fee_mode',
        'capacity',
        'registration_open',
        'accepts_papers',
        'is_published',
        'is_featured',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'fee_mode' => FeeMode::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_team' => 'boolean',
            'min_team_size' => 'integer',
            'max_team_size' => 'integer',
            'fee' => 'integer',
            'capacity' => 'integer',
            'registration_open' => 'boolean',
            'accepts_papers' => 'boolean',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Event $event): void {
            if (blank($event->slug) || $event->isDirty('name') && ! $event->isDirty('slug')) {
                $event->slug = static::uniqueSlug($event->name, $event->exists ? $event->id : null);
            }

            if (! $event->is_team) {
                $event->min_team_size = 1;
                $event->max_team_size = 1;
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'event';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('starts_at')->orderBy('id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function departmentRecord(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Display label: the linked department (multi-department mode) or the free-text department.
     */
    public function departmentLabel(): ?string
    {
        return $this->departmentRecord->short_name ?? $this->department;
    }

    /**
     * @return BelongsToMany<Coordinator, $this, CoordinatorEvent>
     */
    public function coordinators(): BelongsToMany
    {
        return $this->belongsToMany(Coordinator::class)->using(CoordinatorEvent::class)->withTimestamps();
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * @return HasMany<RegistrationMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    /**
     * @return HasMany<EventResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(EventResult::class)->orderBy('position');
    }

    /**
     * @return HasMany<PaperSubmission, $this>
     */
    public function paperSubmissions(): HasMany
    {
        return $this->hasMany(PaperSubmission::class);
    }

    /**
     * @return HasMany<Feedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function teamSizeLabel(): string
    {
        if (! $this->is_team) {
            return __('Solo');
        }

        return $this->min_team_size === $this->max_team_size
            ? (string) $this->max_team_size
            : $this->min_team_size.'–'.$this->max_team_size;
    }

    public function isFree(): bool
    {
        return $this->fee === 0;
    }

    /**
     * Fee in paise for a team of the given size.
     */
    public function feeFor(int $teamSize): int
    {
        return $this->fee_mode === FeeMode::PerMember ? $this->fee * max(1, $teamSize) : $this->fee;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isPast();
    }

    public function isFull(): bool
    {
        if ($this->capacity === null) {
            return false;
        }

        return $this->registrations()->where('status', '!=', RegistrationStatus::Cancelled)->count() >= $this->capacity;
    }

    public function acceptsRegistrations(): bool
    {
        return $this->is_published && $this->registration_open && ! $this->hasStarted();
    }
}
