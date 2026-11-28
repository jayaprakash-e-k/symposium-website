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

    /** Poster generated from Settings (public disk path); an uploaded $poster takes precedence. */
    public ?string $generated_poster;

    public string $participant_code_prefix;

    /** Zero-padded length of the number in participant IDs (ESEC0001 = 4). */
    public int $participant_code_digits;

    /** @var list<string> Signature labels printed on certificates, left to right. */
    public array $certificate_signatories;

    public ?CarbonImmutable $starts_at;

    public ?CarbonImmutable $ends_at;

    public bool $multi_department;

    public static function group(): string
    {
        return 'symposium';
    }

    public function participantCode(int $number): string
    {
        return strtoupper($this->participant_code_prefix).str_pad((string) $number, max(1, min(8, $this->participant_code_digits)), '0', STR_PAD_LEFT);
    }

    public function posterPath(): ?string
    {
        return $this->poster ?: $this->generated_poster;
    }

    public function fullName(): string
    {
        return trim($this->name.' '.$this->edition);
    }
}
