<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // First-run setup wizard
        $this->migrator->add('setup.completed_at', null);
        $this->migrator->add('setup.completed_by', null);

        // Multi-department mode
        $this->migrator->add('symposium.multi_department', false);

        // On-spot self-registration through the venue / event QR codes
        $this->migrator->add('registration.onspot_self_registration', true);

        // Landing page
        $this->migrator->add('content.sections', [
            ['key' => 'hero', 'enabled' => true],
            ['key' => 'ticker', 'enabled' => true],
            ['key' => 'about', 'enabled' => true],
            ['key' => 'stats', 'enabled' => true],
            ['key' => 'departments', 'enabled' => true],
            ['key' => 'events', 'enabled' => true],
            ['key' => 'agenda', 'enabled' => true],
            ['key' => 'speakers', 'enabled' => true],
            ['key' => 'prizes', 'enabled' => true],
            ['key' => 'sponsors', 'enabled' => true],
            ['key' => 'gallery', 'enabled' => true],
            ['key' => 'faq', 'enabled' => true],
            ['key' => 'venue', 'enabled' => true],
            ['key' => 'contact', 'enabled' => true],
        ]);
        $this->migrator->add('content.announcement_text', null);
        $this->migrator->add('content.announcement_url', null);
        $this->migrator->add('content.announcement_until', null);
        $this->migrator->add('content.hero_image', null);
        $this->migrator->add('content.highlights', []);
        $this->migrator->add('content.show_live_stats', true);
        $this->migrator->add('content.prizes', []);
        $this->migrator->add('content.faqs', []);
        $this->migrator->add('content.travel_info', null);
        $this->migrator->add('content.seo_title', null);
        $this->migrator->add('content.seo_description', null);
        $this->migrator->add('content.seo_keywords', null);
        $this->migrator->add('content.og_image', null);
    }
};
