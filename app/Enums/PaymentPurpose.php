<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentPurpose: string implements HasColor, HasLabel
{
    case RegistrationFee = 'registration_fee';

    case EventFee = 'event_fee';

    public function getLabel(): string
    {
        return match ($this) {
            self::RegistrationFee => 'Registration fee',
            self::EventFee => 'Event fee',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::RegistrationFee => 'primary',
            self::EventFee => 'info',
        };
    }
}
