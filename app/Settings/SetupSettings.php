<?php

namespace App\Settings;

use Carbon\CarbonImmutable;
use Spatie\LaravelSettings\Settings;

class SetupSettings extends Settings
{
    public ?CarbonImmutable $completed_at;

    public ?int $completed_by;

    public static function group(): string
    {
        return 'setup';
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }
}
