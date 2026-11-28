<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Poster rendered from Settings by `php artisan poster:generate` (an uploaded poster takes precedence).
        $this->migrator->add('symposium.generated_poster', null);
    }
};
