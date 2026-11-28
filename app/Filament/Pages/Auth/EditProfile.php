<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * Staff profile: name, e-mail, password (current password required to change either of the
 * last two) and the two-factor authentication section Filament adds when MFA is enabled.
 */
class EditProfile extends BaseEditProfile
{
    protected function getEmailFormComponent(): Component
    {
        /** @var TextInput $email */
        $email = parent::getEmailFormComponent();

        // Sign-in looks e-mails up in lower case.
        return $email->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : mb_strtolower(trim($state)));
    }
}
