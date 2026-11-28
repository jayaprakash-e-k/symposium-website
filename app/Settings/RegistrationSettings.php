<?php

namespace App\Settings;

use App\Enums\RegistrationMode;
use Spatie\LaravelSettings\Settings;

class RegistrationSettings extends Settings
{
    public bool $registration_enabled;

    public string $mode;

    /** Registration fee in paise (0 = free). */
    public int $registration_fee;

    public bool $require_fee_before_event_registration;

    public ?int $max_events_per_participant;

    public ?string $guidelines;

    public ?string $guidelines_document;

    /** Allow walk-ins to self-register through the venue / event QR codes. */
    public bool $onspot_self_registration;

    public static function group(): string
    {
        return 'registration';
    }

    public function mode(): RegistrationMode
    {
        return RegistrationMode::tryFrom($this->mode) ?? RegistrationMode::Online;
    }
}
