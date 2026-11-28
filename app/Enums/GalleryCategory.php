<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum GalleryCategory: string implements HasColor, HasLabel
{
    case Gallery = 'gallery';

    case Winners = 'winners';

    public function getLabel(): string
    {
        return match ($this) {
            self::Gallery => 'Event photos',
            self::Winners => 'Winners',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Gallery => 'primary',
            self::Winners => 'success',
        };
    }
}
