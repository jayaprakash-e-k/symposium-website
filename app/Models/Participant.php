<?php

namespace App\Models;

use App\Enums\ParticipantSource;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'college',
        'department',
        'degree',
        'year_of_study',
        'college_roll_no',
        'source',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => ParticipantSource::class,
            'fee_paid_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    public function ledRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'leader_id');
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'registration_members')
            ->withPivot(['event_registration_id', 'attendance'])
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function registrationFeePayments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function hasPaidRegistrationFee(): bool
    {
        return $this->fee_paid_at !== null;
    }

    public function displayName(): string
    {
        return $this->user->name.' ('.$this->code.')';
    }
}
