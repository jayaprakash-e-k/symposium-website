<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasColor, HasLabel
{
    case Razorpay = 'razorpay';

    case Onspot = 'onspot';

    case Waived = 'waived';

    public function getLabel(): string
    {
        return match ($this) {
            self::Razorpay => 'Online (Razorpay)',
            self::Onspot => 'On-spot',
            self::Waived => 'Waived',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Razorpay => 'primary',
            self::Onspot => 'info',
            self::Waived => 'gray',
        };
    }
}
