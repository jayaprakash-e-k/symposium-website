<?php

namespace App\Settings;

use App\Support\FormData;
use Carbon\CarbonImmutable;
use Spatie\LaravelSettings\Settings;

class ContentSettings extends Settings
{
    public ?string $hero_heading;

    public ?string $hero_subheading;

    public ?string $about_heading;

    public ?string $about_text;

    public bool $show_countdown;

    public bool $show_timeline;

    public bool $show_gallery;

    public bool $show_venue;

    public bool $show_contacts;

    /** @phpstan-var array<int, array{key: string, enabled: bool}> Landing page section order and visibility. */
    public array $sections;

    public ?string $announcement_text;

    public ?string $announcement_url;

    public ?CarbonImmutable $announcement_until;

    public ?string $hero_image;

    /** @phpstan-var array<int, array{value: string, label: string}> Admin-entered highlight numbers. */
    public array $highlights;

    public bool $show_live_stats;

    /** @phpstan-var array<int, array{title: string, amount?: string|null, description?: string|null}> */
    public array $prizes;

    /** @phpstan-var array<int, array{question: string, answer: string}> */
    public array $faqs;

    public ?string $travel_info;

    public ?string $seo_title;

    public ?string $seo_description;

    public ?string $seo_keywords;

    public ?string $og_image;

    /**
     * Enabled section keys in display order.
     *
     * @return list<string>
     */
    public function enabledSections(): array
    {
        $keys = [];

        foreach (FormData::from(['sections' => $this->sections])->rows('sections') as $section) {
            if ($section->bool('enabled')) {
                $keys[] = $section->string('key');
            }
        }

        return $keys;
    }

    public function announcementIsActive(): bool
    {
        return filled($this->announcement_text) && ($this->announcement_until === null || $this->announcement_until->isFuture());
    }

    public static function group(): string
    {
        return 'content';
    }
}
