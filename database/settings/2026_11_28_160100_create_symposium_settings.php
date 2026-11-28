<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Branding
        $this->migrator->add('branding.college_name', 'Your College of Engineering');
        $this->migrator->add('branding.college_short_name', 'College');
        $this->migrator->add('branding.college_tagline', null);
        $this->migrator->add('branding.college_website', null);
        $this->migrator->add('branding.college_address', null);
        $this->migrator->add('branding.college_logo', null);
        $this->migrator->add('branding.accreditation_logo', null);
        $this->migrator->add('branding.symposium_logo', null);
        $this->migrator->add('branding.favicon', null);
        $this->migrator->add('branding.primary_color', '#4f46e5');
        $this->migrator->add('branding.secondary_color', '#0f172a');
        $this->migrator->add('branding.accent_color', '#f59e0b');
        $this->migrator->add('branding.footer_credit', null);

        // Symposium
        $this->migrator->add('symposium.name', 'Symposium');
        $this->migrator->add('symposium.edition', (string) now()->year);
        $this->migrator->add('symposium.tagline', 'A National Level Technical Symposium');
        $this->migrator->add('symposium.description', null);
        $this->migrator->add('symposium.vision', null);
        $this->migrator->add('symposium.organizing_departments', null);
        $this->migrator->add('symposium.venue', null);
        $this->migrator->add('symposium.map_embed_url', null);
        $this->migrator->add('symposium.poster', null);
        $this->migrator->add('symposium.participant_code_prefix', 'SYM');
        $this->migrator->add('symposium.starts_at', null);
        $this->migrator->add('symposium.ends_at', null);

        // Schedule / important dates
        $this->migrator->add('schedule.registration_opens_at', null);
        $this->migrator->add('schedule.registration_closes_at', null);
        $this->migrator->add('schedule.paper_submission_deadline', null);
        $this->migrator->add('schedule.feedback_opens_at', null);
        $this->migrator->add('schedule.results_announced_at', null);
        $this->migrator->add('schedule.milestones', []);

        // Contact
        $this->migrator->add('contact.email', null);
        $this->migrator->add('contact.phone', null);
        $this->migrator->add('contact.faculty_coordinators', []);
        $this->migrator->add('contact.student_coordinators', []);
        $this->migrator->add('contact.social_links', []);

        // Registration
        $this->migrator->add('registration.registration_enabled', false);
        $this->migrator->add('registration.mode', 'online');
        $this->migrator->add('registration.registration_fee', 0);
        $this->migrator->add('registration.require_fee_before_event_registration', false);
        $this->migrator->add('registration.max_events_per_participant', null);
        $this->migrator->add('registration.guidelines', null);
        $this->migrator->add('registration.guidelines_document', null);

        // Payments (secrets encrypted at rest)
        $this->migrator->add('payments.online_payments_enabled', false);
        $this->migrator->add('payments.razorpay_key_id', null);
        $this->migrator->addEncrypted('payments.razorpay_key_secret', null);
        $this->migrator->addEncrypted('payments.razorpay_webhook_secret', null);

        // Mail
        $this->migrator->add('mail.from_address', null);
        $this->migrator->add('mail.from_name', null);
        $this->migrator->add('mail.reply_to', null);
        $this->migrator->add('mail.signature', null);

        // Landing page content
        $this->migrator->add('content.hero_heading', null);
        $this->migrator->add('content.hero_subheading', null);
        $this->migrator->add('content.about_heading', 'About the symposium');
        $this->migrator->add('content.about_text', null);
        $this->migrator->add('content.show_countdown', true);
        $this->migrator->add('content.show_timeline', true);
        $this->migrator->add('content.show_gallery', true);
        $this->migrator->add('content.show_venue', true);
        $this->migrator->add('content.show_contacts', true);
    }
};
