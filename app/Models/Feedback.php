<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Event $event Required relation (non-null foreign key).
 * @property-read Participant $participant Required relation (non-null foreign key).
 */
class Feedback extends Model
{
    protected $table = 'feedback';

    /**
     * @var list<string>
     */
    protected $fillable = ['event_id', 'participant_id', 'rating', 'comments'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['rating' => 'integer'];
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
