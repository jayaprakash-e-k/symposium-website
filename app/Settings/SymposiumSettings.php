<?php

namespace App\Settings;

use Carbon\CarbonImmutable;
use Spatie\LaravelSettings\Settings;

class SymposiumSettings extends Settings
{
    public string $name;

    public string $edition;

    public ?string $tagline;

    public ?string $description;

    public ?string $vision;

    public ?string $organizing_departments;

    public ?string $venue;

    public ?string $map_embed_url;

    public ?string $poster;

    public string $participant_code_prefix;

    public ?CarbonImmutable $starts_at;

    public ?CarbonImmutable $ends_at;

    public bool $multi_department;

    public static function group(): string
    {
        return 'symposium';
    }

    public function fullName(): string
    {
        return trim($this->name.' '.$this->edition);
    }
}
