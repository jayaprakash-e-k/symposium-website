<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RegistrationMode: string implements HasColor, HasLabel
{
    case Online = 'online';

    case Onspot = 'onspot';

    public function getLabel(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Onspot => 'On-spot only',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Online => 'primary',
            self::Onspot => 'warning',
        };
    }
}
