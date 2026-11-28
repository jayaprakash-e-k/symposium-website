<?php

namespace App\Actions\Fortify;

use App\Settings\RegistrationSettings;
use App\Support\FormData;

/**
 * Allowed values for participant academic details (configured in Settings → Registration).
 */
final class ProfileOptions
{
    public function __construct(private RegistrationSettings $registration) {}

    /**
     * @return list<string>
     */
    public function degrees(): array
    {
        return $this->clean($this->registration->degree_options);
    }

    /**
     * @return list<string>
     */
    public function years(): array
    {
        return $this->clean($this->registration->year_options);
    }

    /**
     * @return array<string, string>
     */
    public function degreeOptions(): array
    {
        $degrees = $this->degrees();

        return array_combine($degrees, $degrees);
    }

    /**
     * @return array<string, string>
     */
    public function yearOptions(): array
    {
        $years = $this->years();

        return array_combine($years, $years);
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    private function clean(array $values): array
    {
        return array_values(array_unique(array_filter(array_map(fn (mixed $value): string => trim(FormData::textOf($value)), $values), fn (string $value): bool => $value !== '')));
    }
}
