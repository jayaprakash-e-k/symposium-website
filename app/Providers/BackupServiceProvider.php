<?php

namespace App\Providers;

use App\Services\Backups\BackupDestinations;
use Illuminate\Support\ServiceProvider;
use Spatie\Backup\Config\Config;
use Throwable;

/**
 * Applies Settings → Backups to spatie/laravel-backup just before its configuration is first used
 * (commands, monitoring, the Backups page), and registers the optional Google Drive disk driver.
 */
class BackupServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        BackupDestinations::registerGoogleDriver();

        $this->app->beforeResolving(Config::class, function (): void {
            try {
                $this->app->make(BackupDestinations::class)->apply();
            } catch (Throwable) {
                // Settings table not migrated yet (fresh install): keep config/backup.php defaults.
            }
        });
    }
}
