<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case Created = 'created';

    case Paid = 'paid';

    case Failed = 'failed';

    case Refunded = 'refunded';

    /** An online checkout that was opened but never completed. */
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Created => 'Pending',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
            self::Expired => 'Not completed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Created => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Refunded => 'gray',
            self::Expired => 'gray',
        };
    }
}
