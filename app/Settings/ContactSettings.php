<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ContactSettings extends Settings
{
    public ?string $email;

    public ?string $phone;

    /** @phpstan-var array<int, array{name: string, phone?: string|null, role?: string|null}> */
    public array $faculty_coordinators;

    /** @phpstan-var array<int, array{name: string, phone?: string|null, role?: string|null}> */
    public array $student_coordinators;

    /** @phpstan-var array<int, array{platform: string, url: string}> */
    public array $social_links;

    public static function group(): string
    {
        return 'contact';
    }
}
