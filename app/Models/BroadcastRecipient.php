<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Throwable;

/**
 * One row per person an announcement was addressed to, with its delivery outcome.
 *
 * @property-read Broadcast $broadcast Required relation (non-null foreign key).
 */
class BroadcastRecipient extends Model
{
    public const QUEUED = 'queued';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    /**
     * @var list<string>
     */
    protected $fillable = ['broadcast_id', 'user_id', 'participant_id', 'email', 'name', 'status'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Broadcast, $this>
     */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * A short, display-safe reason: the exception type plus its message with quoted values
     * (usernames, hosts, tokens) and long hex/base64 runs blanked out.
     */
    public static function describeError(Throwable $e): string
    {
        $message = preg_replace(['/"[^"]*"/', "/'[^']*'/", '/[A-Za-z0-9+\/=_-]{24,}/'], ['"…"', "'…'", '…'], $e->getMessage()) ?? '';

        return Str::limit(class_basename($e).': '.trim(preg_replace('/\s+/', ' ', $message) ?? ''), 250, '…');
    }
}
