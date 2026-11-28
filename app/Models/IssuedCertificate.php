<?php

namespace App\Models;

use App\Enums\CertificateType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A certificate given to one person. The resolved variables are snapshotted in `data`
 * so the PDF can be re-rendered identically; the random `code` is used for verification.
 *
 * @property array<string, string> $data
 */
class IssuedCertificate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'type', 'certificate_template_id', 'participant_id', 'coordinator_id', 'event_id', 'event_result_id',
        'position', 'recipient_name', 'recipient_email', 'data', 'signatory_ids', 'issued_at', 'issued_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CertificateType::class,
            'data' => 'array',
            'signatory_ids' => 'array',
            'position' => 'integer',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (IssuedCertificate $certificate): void {
            $certificate->code ??= static::newCode();
        });
    }

    /**
     * Unguessable verification code, e.g. 7KQ2-M9XD-4TRP-W8HC.
     */
    public static function newCode(): string
    {
        do {
            $raw = '';
            $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

            for ($i = 0; $i < 16; $i++) {
                $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = implode('-', str_split($raw, 4));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * @param  Builder<IssuedCertificate>  $query
     */
    #[Scope]
    protected function valid(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    /**
     * @return BelongsTo<CertificateTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * @return BelongsTo<Coordinator, $this>
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Coordinator::class);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<EventResult, $this>
     */
    public function result(): BelongsTo
    {
        return $this->belongsTo(EventResult::class, 'event_result_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function verifyUrl(): string
    {
        return route('certificates.verify', $this->code);
    }

    public function fileName(): string
    {
        return Str::slug($this->type->value.'-'.($this->data['participant.code'] ?? $this->recipient_name).'-'.($this->data['event.name'] ?? 'certificate')).'.pdf';
    }
}
