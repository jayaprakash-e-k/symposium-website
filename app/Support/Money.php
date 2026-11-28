<?php

namespace App\Support;

use Illuminate\Support\Number;

class Money
{
    /**
     * Format an amount stored in paise as Indian rupees.
     */
    public static function format(int $paise, string $currency = 'INR'): string
    {
        return Number::currency($paise / 100, $currency, 'en_IN', $paise % 100 === 0 ? 0 : 2);
    }

    public static function toPaise(float|int|string|null $rupees): int
    {
        return (int) round(((float) $rupees) * 100);
    }
}
