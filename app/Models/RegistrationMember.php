<?php

namespace App\Models;

use App\Enums\Attendance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read EventRegistration $registration Required relation (non-null foreign key).
 * @property-read Event $event Required relation (non-null foreign key).
 * @property-read Participant $participant Required relation (non-null foreign key).
 */
class RegistrationMember extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['event_registration_id', 'event_id', 'participant_id', 'attendance'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance' => Attendance::class,
        ];
    }

    /**
     * @return BelongsTo<EventRegistration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }
}
