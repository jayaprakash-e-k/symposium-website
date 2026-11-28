<?php

namespace App\Support;

use App\Settings\RegionalSettings;
use Illuminate\Support\Number;
use NumberFormatter;
use Throwable;

/**
 * Amounts are stored as integers in the currency's minor unit (paise, cents, …).
 */
class Money
{
    public static function format(int $minorUnits, ?string $currency = null): string
    {
        $currency ??= self::currency();
        $precision = $minorUnits % 100 === 0 ? 0 : 2;

        return Number::currency($minorUnits / 100, $currency, self::locale(), $precision)
            ?: $currency.' '.number_format($minorUnits / 100, $precision);
    }

    public static function toPaise(float|int|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * The configured ISO 4217 currency code.
     */
    public static function currency(): string
    {
        return self::regional()?->currency ?: 'INR';
    }

    public static function locale(): string
    {
        return self::regional()?->locale ?: 'en_IN';
    }

    /**
     * The currency symbol for form prefixes, e.g. ₹ or $.
     */
    public static function symbol(): string
    {
        $formatter = new NumberFormatter(self::locale().'@currency='.self::currency(), NumberFormatter::CURRENCY);

        return $formatter->getSymbol(NumberFormatter::CURRENCY_SYMBOL) ?: self::currency();
    }

    /**
     * Settings may be unavailable before the first migration (install, package discovery).
     */
    private static function regional(): ?RegionalSettings
    {
        try {
            return app(RegionalSettings::class);
        } catch (Throwable) {
            return null;
        }
    }
}
