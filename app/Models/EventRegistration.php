<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Database\Factories\EventRegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class EventRegistration extends Model
{
    /** @use HasFactory<EventRegistrationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['event_id', 'leader_id', 'team_name', 'status'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'leader_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'registration_members')
            ->withPivot(['attendance'])
            ->withTimestamps();
    }

    public function paperSubmission(): HasOne
    {
        return $this->hasOne(PaperSubmission::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function amountDue(): int
    {
        return $this->event->feeFor($this->members()->count());
    }

    public function isLedBy(Participant $participant): bool
    {
        return $this->leader_id === $participant->getKey();
    }

    public function hasMember(Participant $participant): bool
    {
        return $this->members()->where('participant_id', $participant->getKey())->exists();
    }

    public function label(): string
    {
        return $this->team_name ?: $this->leader->user->name;
    }
}
