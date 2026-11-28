<?php

namespace App\Models;

use App\Enums\CoordinatorPosition;
use Database\Factories\CoordinatorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property-read User $user Required relation (non-null foreign key).
 */
class Coordinator extends Model
{
    /** @use HasFactory<CoordinatorFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'identifier', 'department', 'position'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => CoordinatorPosition::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Event, $this, CoordinatorEvent>
     */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->using(CoordinatorEvent::class)->withTimestamps();
    }
}
