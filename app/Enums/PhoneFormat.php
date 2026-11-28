<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Accepted phone number formats. Presets only: admins never enter raw regular expressions.
 */
enum PhoneFormat: string implements HasLabel
{
    case IndianMobile = 'in_mobile';

    case International = 'international';

    case Any = 'any';

    public function getLabel(): string
    {
        return match ($this) {
            self::IndianMobile => 'Indian mobile (10 digits, starts with 6–9)',
            self::International => 'International (E.164, e.g. +447911123456)',
            self::Any => 'Any (7–15 digits, spaces, + and - allowed)',
        };
    }

    public function pattern(): string
    {
        return match ($this) {
            self::IndianMobile => '/^[6-9][0-9]{9}$/',
            self::International => '/^\+?[1-9][0-9]{7,14}$/',
            self::Any => '/^\+?[0-9][0-9 \-]{5,18}[0-9]$/',
        };
    }

    /**
     * Pattern for the HTML `pattern` attribute (no delimiters).
     */
    public function htmlPattern(): string
    {
        return substr($this->pattern(), 2, -2);
    }

    public function message(): string
    {
        return match ($this) {
            self::IndianMobile => __('Enter a valid 10-digit mobile number.'),
            self::International => __('Enter the number in international format, e.g. +447911123456.'),
            self::Any => __('Enter a valid phone number.'),
        };
    }

    public function placeholder(): string
    {
        return match ($this) {
            self::IndianMobile => '9876543210',
            self::International => '+447911123456',
            self::Any => '+1 555 010 2030',
        };
    }
}
