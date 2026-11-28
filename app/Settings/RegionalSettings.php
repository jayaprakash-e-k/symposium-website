<?php

namespace App\Settings;

use App\Enums\PhoneFormat;
use Spatie\LaravelSettings\Settings;

class RegionalSettings extends Settings
{
    /** ISO 4217 currency code; amounts are stored in the currency's minor unit. */
    public string $currency;

    /** ICU locale used to format money, e.g. en_IN. */
    public string $locale;

    public string $phone_format;

    public static function group(): string
    {
        return 'regional';
    }

    public function phoneFormat(): PhoneFormat
    {
        return PhoneFormat::tryFrom($this->phone_format) ?? PhoneFormat::IndianMobile;
    }

    /**
     * Validation rules for a phone number field.
     *
     * @return list<string>
     */
    public function phoneRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:20', 'regex:'.$this->phoneFormat()->pattern()];
    }
}
