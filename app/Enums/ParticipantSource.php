<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ParticipantSource: string implements HasColor, HasLabel
{
    case Online = 'online';

    case Onspot = 'onspot';

    case Import = 'import';

    public function getLabel(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Onspot => 'On-spot',
            self::Import => 'Imported',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Online => 'primary',
            self::Onspot => 'info',
            self::Import => 'gray',
        };
    }
}
