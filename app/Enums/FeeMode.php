<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum FeeMode: string implements HasColor, HasLabel
{
    case PerTeam = 'per_team';

    case PerMember = 'per_member';

    public function getLabel(): string
    {
        return match ($this) {
            self::PerTeam => 'Per team',
            self::PerMember => 'Per member',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PerTeam => 'primary',
            self::PerMember => 'info',
        };
    }
}
