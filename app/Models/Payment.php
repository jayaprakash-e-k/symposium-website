<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Number;

/**
 * @property-read Participant $participant Required relation (non-null foreign key).
 */
class Payment extends Model
{
    /**
     * Status, gateway ids and audit columns are set explicitly by PaymentService, never mass-assigned.
     *
     * @var list<string>
     */
    protected $fillable = ['participant_id', 'purpose', 'payable_type', 'payable_id', 'amount', 'currency', 'method', 'reference', 'meta'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => PaymentPurpose::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    /** Unfinished online checkouts are hidden from the participant after this many minutes. */
    public const ABANDONED_AFTER_MINUTES = 30;

    /** ...and marked as expired by the scheduler after this many hours. */
    public const EXPIRE_AFTER_HOURS = 24;

    /**
     * What the participant sees in their payment history: everything except online checkouts that were
     * opened and closed without paying (recent ones stay visible while the checkout may still complete).
     *
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function visibleToParticipant(Builder $query): void
    {
        $query->whereNot(fn (Builder $q) => $q
            ->where('method', PaymentMethod::Razorpay)
            ->where(fn (Builder $q) => $q
                ->where('status', PaymentStatus::Expired)
                ->orWhere(fn (Builder $q) => $q->where('status', PaymentStatus::Created)->where('created_at', '<', now()->subMinutes(self::ABANDONED_AFTER_MINUTES)))));
    }

    /**
     * Payments a staff member may see. Staff limited to some events (coordinators, department admins)
     * see event fees of those events and registration fees of participants registered for them.
     *
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function managedBy(Builder $query, User $user): void
    {
        $ids = $user->managedEventIds();

        if ($ids === null) {
            return;
        }

        $eventIds = $ids->all();

        $query->where(fn (Builder $q) => $q
            ->whereHasMorph('payable', [EventRegistration::class], fn (Builder $registration) => $registration->whereIn('event_id', $eventIds))
            ->orWhereHasMorph('payable', [Participant::class], fn (Builder $participant) => $participant
                ->whereHas('memberships', fn (Builder $member) => $member->whereIn('event_id', $eventIds))));
    }

    public function isManagedBy(User $user): bool
    {
        return $user->managedEventIds() === null
            || static::query()->whereKey($this->getKey())->managedBy($user)->exists();
    }

    /**
     * Online checkouts still unpaid after EXPIRE_AFTER_HOURS.
     *
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function abandoned(Builder $query): void
    {
        $query->where('method', PaymentMethod::Razorpay)
            ->where('status', PaymentStatus::Created)
            ->where('created_at', '<', now()->subHours(self::EXPIRE_AFTER_HOURS));
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }

    /**
     * Receipt number shown on receipt e-mails and PDFs, e.g. RCPT-000042.
     */
    public function receiptNumber(): string
    {
        return 'RCPT-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function formattedAmount(): string
    {
        return Number::currency($this->amount / 100, $this->currency, Money::locale())
            ?: $this->currency.' '.number_format($this->amount / 100, 2);
    }
}
