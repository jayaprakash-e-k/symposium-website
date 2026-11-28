<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CoordinatorPosition: string implements HasColor, HasLabel
{
    case Faculty = 'faculty';

    case Student = 'student';

    public function getLabel(): string
    {
        return match ($this) {
            self::Faculty => 'Faculty',
            self::Student => 'Student',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Faculty => 'primary',
            self::Student => 'gray',
        };
    }
}
