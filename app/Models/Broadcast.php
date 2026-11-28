<?php

namespace App\Models;

use App\Support\FormData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Broadcast extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['email_template_id', 'subject', 'body', 'audience'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'sent_at' => 'datetime',
            'recipients_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<EmailTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<BroadcastRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(BroadcastRecipient::class);
    }

    /**
     * Re-derive the delivery counters from the recipient log.
     */
    public function syncCounts(): void
    {
        $counts = $this->recipients()->toBase()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        $this->forceFill([
            'sent_count' => FormData::from($counts->all())->int(BroadcastRecipient::SENT),
            'failed_count' => FormData::from($counts->all())->int(BroadcastRecipient::FAILED),
        ])->save();
    }
}
