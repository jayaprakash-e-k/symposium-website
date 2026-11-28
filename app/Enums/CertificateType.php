<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CertificateType: string implements HasColor, HasLabel
{
    case Participation = 'participation';

    case Winner = 'winner';

    case Merit = 'merit';

    case Coordinator = 'coordinator';

    case Custom = 'custom';

    public function getLabel(): string
    {
        return match ($this) {
            self::Participation => 'Participation',
            self::Winner => 'Winner',
            self::Merit => 'Merit',
            self::Coordinator => 'Coordinator',
            self::Custom => 'Custom',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Participation => 'info',
            self::Winner => 'warning',
            self::Merit => 'success',
            self::Coordinator => 'primary',
            self::Custom => 'gray',
        };
    }

    /**
     * Heading printed on the built-in "Classic" certificate.
     */
    public function title(): string
    {
        return match ($this) {
            self::Participation => __('Certificate of Participation'),
            self::Winner, self::Merit => __('Certificate of Merit'),
            self::Coordinator => __('Certificate of Appreciation'),
            self::Custom => __('Certificate'),
        };
    }

    /**
     * Whether certificates of this type are given to participants (all but coordinator).
     */
    public function forParticipants(): bool
    {
        return $this !== self::Coordinator;
    }
}
