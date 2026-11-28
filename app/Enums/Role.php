<?php

namespace App\Enums;

use App\Support\FormData;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The built-in system roles (see config/permissions.php). Admins may add custom roles in the panel.
 */
enum Role: string implements HasColor, HasLabel
{
    case SuperAdmin = 'super-admin';

    case Admin = 'admin';

    case OverallCoordinator = 'overall-coordinator';

    case Coordinator = 'coordinator';

    case DepartmentAdmin = 'department-admin';

    case Participant = 'participant';

    public function getLabel(): string
    {
        return FormData::textOf(config("permissions.roles.{$this->value}.label"), $this->name);
    }

    public function getColor(): string
    {
        return FormData::textOf(config("permissions.roles.{$this->value}.color"), 'gray');
    }
}
