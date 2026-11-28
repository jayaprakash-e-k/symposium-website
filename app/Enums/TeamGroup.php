<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Sections of the public Team page, in display order.
 */
enum TeamGroup: string implements HasLabel
{
    case Patrons = 'patrons';

    case FacultyAdvisors = 'faculty';

    case Organising = 'organising';

    case StudentCoordinators = 'students';

    case Volunteers = 'volunteers';

    case Developers = 'developers';

    public function getLabel(): string
    {
        return match ($this) {
            self::Patrons => __('Patrons'),
            self::FacultyAdvisors => __('Faculty advisors'),
            self::Organising => __('Organising committee'),
            self::StudentCoordinators => __('Student coordinators'),
            self::Volunteers => __('Volunteers'),
            self::Developers => __('Web team'),
        };
    }
}
