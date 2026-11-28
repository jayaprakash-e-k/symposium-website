<?php

namespace App\Services;

use App\Models\OneTimeCode;
use App\Models\User;
use App\Support\FormData;

/**
 * Issues and checks short numeric codes (e-mail verification).
 *
 * Codes are stored as an HMAC (never in plain text), expire, and are
 * invalidated after a fixed number of wrong attempts.
 */
class OneTimeCodeService
{
    public const PURPOSE_EMAIL_VERIFICATION = 'email_verification';

    public const MAX_ATTEMPTS = 5;

    public const TTL_MINUTES = 10;

    public function issue(User $user, string $purpose): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        OneTimeCode::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'purpose' => $purpose],
            [
                'code_hash' => $this->hash($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ],
        );

        return $code;
    }

    /**
     * @return 'valid'|'invalid'|'expired'|'locked'
     */
    public function verify(User $user, string $purpose, string $code): string
    {
        $record = OneTimeCode::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', $purpose)
            ->first();

        if ($record === null || $record->expires_at->isPast()) {
            $record?->delete();

            return 'expired';
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $record->delete();

            return 'locked';
        }

        if (! hash_equals($record->code_hash, $this->hash(trim($code)))) {
            $record->increment('attempts');

            return $record->attempts >= self::MAX_ATTEMPTS ? 'locked' : 'invalid';
        }

        $record->delete();

        return 'valid';
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, FormData::textOf(config('app.key')));
    }
}
