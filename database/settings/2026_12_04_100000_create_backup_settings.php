<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('backups.enabled', true);
        $this->migrator->add('backups.destinations', ['local']);
        $this->migrator->add('backups.schedule_time', '02:30');
        $this->migrator->add('backups.keep_daily_days', 7);
        $this->migrator->add('backups.keep_weekly_weeks', 4);
        $this->migrator->add('backups.keep_monthly_months', 3);
        $this->migrator->add('backups.notify_email', null);
        $this->migrator->addEncrypted('backups.archive_password', null);

        $this->migrator->add('backups.s3_key', null);
        $this->migrator->addEncrypted('backups.s3_secret', null);
        $this->migrator->add('backups.s3_region', null);
        $this->migrator->add('backups.s3_bucket', null);
        $this->migrator->add('backups.s3_endpoint', null);
        $this->migrator->add('backups.s3_path_style', false);
        $this->migrator->add('backups.s3_folder', null);

        $this->migrator->addEncrypted('backups.google_service_account_json', null);
        $this->migrator->add('backups.google_folder_id', null);
    }
};
