<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BrandingSettings extends Settings
{
    public string $college_name;

    public string $college_short_name;

    public ?string $college_tagline;

    public ?string $college_website;

    public ?string $college_address;

    public ?string $college_logo;

    public ?string $accreditation_logo;

    public ?string $symposium_logo;

    public ?string $favicon;

    public string $primary_color;

    public string $secondary_color;

    public string $accent_color;

    public ?string $footer_credit;

    public static function group(): string
    {
        return 'branding';
    }
}
