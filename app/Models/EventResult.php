<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventResult extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['event_id', 'position', 'event_registration_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'notified_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    public function positionLabel(): string
    {
        return match ($this->position) {
            1 => 'First place',
            2 => 'Second place',
            3 => 'Third place',
            default => 'Position '.$this->position,
        };
    }
}
