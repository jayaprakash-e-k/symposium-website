<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Regional formats
        $this->migrator->add('regional.currency', 'INR');
        $this->migrator->add('regional.locale', 'en_IN');
        $this->migrator->add('regional.phone_format', 'in_mobile');

        // Registration form options
        $this->migrator->add('registration.degree_options', ['BE', 'BTECH', 'ME', 'MTECH', 'BSC', 'MSC', 'BCA', 'MCA', 'DIPLOMA', 'OTHER']);
        $this->migrator->add('registration.year_options', ['I', 'II', 'III', 'IV', 'V']);
        $this->migrator->add('registration.terms_text', 'I agree to follow the event rules and the college code of conduct.');

        // Participant IDs and certificates
        $this->migrator->add('symposium.participant_code_digits', 4);
        $this->migrator->add('symposium.certificate_signatories', ['Event Coordinator', 'Head of the Department', 'Principal']);
    }
};
