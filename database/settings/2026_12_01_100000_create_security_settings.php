<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('security.two_factor_required_roles', ['super-admin', 'admin']);
        $this->migrator->add('security.activity_log_retention_days', 365);
    }
};
