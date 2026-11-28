<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EventCategory: string implements HasColor, HasLabel
{
    case Technical = 'technical';

    case NonTechnical = 'non_technical';

    public function getLabel(): string
    {
        return match ($this) {
            self::Technical => 'Technical',
            self::NonTechnical => 'Non-technical',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Technical => 'primary',
            self::NonTechnical => 'success',
        };
    }
}
