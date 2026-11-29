<?php

use App\Jobs\RunBackupJob;
use App\Services\Backups\BackupSchedule;
use App\Services\Health\HealthChecker;
use App\Support\AuditRetention;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Heartbeat for the health check: proves cron runs `schedule:run` every minute.
Schedule::call(fn () => HealthChecker::recordSchedulerHeartbeat())->everyMinute()->name('health:heartbeat');

// Audit log retention (Settings → Security).
Schedule::command('activitylog:clean', ['--days' => AuditRetention::days(), '--force'])
    ->daily()
    ->withoutOverlapping()
    ->onOneServer();

// Online checkouts opened but never paid (SYM-106).
Schedule::command('payments:expire-abandoned')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

// Backups (Settings → Backups): clean up old archives, back up, then check backup health.
// Needs the cron entry `* * * * * php artisan schedule:run` (see DEPLOY.md).
Schedule::command('backup:clean')
    ->dailyAt(BackupSchedule::cleanupTime())
    ->when(fn (): bool => BackupSchedule::enabled())
    ->withoutOverlapping()
    ->onOneServer();

Schedule::job(new RunBackupJob)
    ->dailyAt(BackupSchedule::time())
    ->name('backup:run')
    ->when(fn (): bool => BackupSchedule::enabled())
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('backup:monitor')
    ->dailyAt('09:00')
    ->when(fn (): bool => BackupSchedule::enabled())
    ->onOneServer();
