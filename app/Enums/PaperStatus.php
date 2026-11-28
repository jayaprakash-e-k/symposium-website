<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaperStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';

    case Selected = 'selected';

    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Under review',
            self::Selected => 'Selected',
            self::Rejected => 'Not selected',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Selected => 'success',
            self::Rejected => 'danger',
        };
    }
}
