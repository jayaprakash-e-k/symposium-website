<?php

namespace App\Services\Health;

use App\Filament\Pages\System;
use App\Services\Backups\BackupStatus;
use App\Support\FormData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs the application's health checks (database, cache, storage, disk, queue, scheduler, mail, backups).
 */
class HealthChecker
{
    public const SCHEDULER_KEY = 'health:scheduler:last';

    public const SCHEDULER_STALE_MINUTES = 5;

    public const BACKUP_STALE_HOURS = 26;

    public const DISK_WARNING_BYTES = 1024 ** 3;

    public const DISK_WARNING_PERCENT = 10;

    /**
     * @return list<HealthCheck>
     */
    public function run(): array
    {
        $checks = [];

        foreach ([
            fn (): HealthCheck => $this->database(),
            fn (): HealthCheck => $this->cache(),
            fn (): HealthCheck => $this->storage(),
            fn (): HealthCheck => $this->storageLink(),
            fn (): HealthCheck => $this->diskSpace(),
            fn (): HealthCheck => $this->queue(),
            fn (): HealthCheck => $this->scheduler(),
            fn (): HealthCheck => $this->mail(),
        ] as $check) {
            $checks[] = $check();
        }

        $checks[] = $this->backups();

        return $checks;
    }

    /**
     * ok | degraded | down: the worst result across the checks.
     *
     * @param  list<HealthCheck>  $checks
     */
    public static function overall(array $checks): string
    {
        $worst = array_reduce($checks, fn (int $carry, HealthCheck $check): int => max($carry, $check->severity()), 0);

        return match ($worst) {
            0 => 'ok',
            1 => 'degraded',
            default => 'down',
        };
    }

    /**
     * Called every minute by the scheduler (routes/console.php).
     */
    public static function recordSchedulerHeartbeat(): void
    {
        Cache::forever(self::SCHEDULER_KEY, CarbonImmutable::now()->toIso8601String());
    }

    public function database(?string $connection = null): HealthCheck
    {
        try {
            $started = microtime(true);
            DB::connection($connection)->select('select 1');
            $ms = (int) round((microtime(true) - $started) * 1000);

            return $ms > 500
                ? HealthCheck::warning('database', 'Database', "Slow response ({$ms} ms).", ['latency_ms' => $ms])
                : HealthCheck::ok('database', 'Database', "Connected ({$ms} ms).", ['latency_ms' => $ms]);
        } catch (Throwable $e) {
            return HealthCheck::failed('database', 'Database', 'Cannot connect to the database.', ['error' => class_basename($e)]);
        }
    }

    public function cache(): HealthCheck
    {
        $key = 'health:probe:'.Str::random(8);

        try {
            Cache::put($key, 'ok', 60);
            $value = Cache::get($key);
            Cache::forget($key);

            return $value === 'ok'
                ? HealthCheck::ok('cache', 'Cache', 'Read and write work ('.FormData::textOf(config('cache.default')).').')
                : HealthCheck::failed('cache', 'Cache', 'A value written to the cache could not be read back.');
        } catch (Throwable $e) {
            return HealthCheck::failed('cache', 'Cache', 'The cache store is not working.', ['error' => class_basename($e)]);
        }
    }

    public function storage(): HealthCheck
    {
        $unwritable = System::unwritableFolders();

        return $unwritable === []
            ? HealthCheck::ok('storage', 'Writable folders', 'storage/ and bootstrap/cache are writable.')
            : HealthCheck::failed('storage', 'Writable folders', 'Not writable by the web server: '.implode(', ', $unwritable).'.');
    }

    public function storageLink(): HealthCheck
    {
        return File::exists(public_path('storage'))
            ? HealthCheck::ok('storage_link', 'Public storage link', 'public/storage is present.')
            : HealthCheck::warning('storage_link', 'Public storage link', 'public/storage is missing: uploaded images will not show. Run php artisan storage:link.');
    }

    public function diskSpace(): HealthCheck
    {
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        if ($free === false || $total === false || $total <= 0) {
            return HealthCheck::warning('disk', 'Disk space', 'Free disk space could not be read.');
        }

        $percent = (int) round($free / $total * 100);
        $meta = ['free_bytes' => (int) $free, 'free_percent' => $percent];
        $message = self::bytes((int) $free)." free ({$percent}%).";

        return $free < self::DISK_WARNING_BYTES || $percent < self::DISK_WARNING_PERCENT
            ? HealthCheck::warning('disk', 'Disk space', 'Low: '.$message, $meta)
            : HealthCheck::ok('disk', 'Disk space', $message, $meta);
    }

    public function queue(): HealthCheck
    {
        $connection = FormData::textOf(config('queue.default'));

        if ($connection === 'sync') {
            return HealthCheck::ok('queue', 'Queue', 'Synchronous: jobs run during the request.');
        }

        try {
            $failed = Schema::hasTable('failed_jobs')
                ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count()
                : 0;

            if ($connection !== 'database' || ! Schema::hasTable('jobs')) {
                return $failed > 0
                    ? HealthCheck::warning('queue', 'Queue', "{$failed} failed job(s) in the last 24 hours.", ['failed_24h' => $failed])
                    : HealthCheck::ok('queue', 'Queue', "Connection: {$connection}.", ['failed_24h' => 0]);
            }

            $pending = DB::table('jobs')->count();
            $oldest = DB::table('jobs')->min('available_at');
            $ageMinutes = is_numeric($oldest) ? (int) floor((time() - (int) $oldest) / 60) : 0;
            $meta = ['pending' => $pending, 'oldest_minutes' => $ageMinutes, 'failed_24h' => $failed];

            if ($ageMinutes > 15) {
                return HealthCheck::warning('queue', 'Queue', "Jobs are waiting ({$pending} pending, oldest {$ageMinutes} min): is a queue worker running?", $meta);
            }

            return $failed > 0
                ? HealthCheck::warning('queue', 'Queue', "{$failed} failed job(s) in the last 24 hours.", $meta)
                : HealthCheck::ok('queue', 'Queue', "{$pending} pending job(s).", $meta);
        } catch (Throwable $e) {
            return HealthCheck::failed('queue', 'Queue', 'The queue tables could not be read.', ['error' => class_basename($e)]);
        }
    }

    public function scheduler(): HealthCheck
    {
        $last = Cache::get(self::SCHEDULER_KEY);

        if (! is_string($last) || $last === '') {
            return HealthCheck::warning('scheduler', 'Scheduler', 'No heartbeat yet: make sure cron runs php artisan schedule:run every minute.');
        }

        try {
            $at = CarbonImmutable::parse($last);
        } catch (Throwable) {
            return HealthCheck::warning('scheduler', 'Scheduler', 'The scheduler heartbeat could not be read.');
        }

        $minutes = (int) floor($at->diffInMinutes(CarbonImmutable::now(), true));
        $meta = ['last_run' => $at->toIso8601String(), 'minutes_ago' => $minutes];

        return $minutes > self::SCHEDULER_STALE_MINUTES
            ? HealthCheck::warning('scheduler', 'Scheduler', "Last ran {$minutes} minutes ago: check the cron entry.", $meta)
            : HealthCheck::ok('scheduler', 'Scheduler', 'Running (last run '.($minutes === 0 ? 'under a minute' : "{$minutes} min").' ago).', $meta);
    }

    public function mail(): HealthCheck
    {
        $mailer = FormData::textOf(config('mail.default'));
        $from = FormData::textOf(config('mail.from.address'));

        if ($mailer === '' || in_array($mailer, ['array', 'log'], true)) {
            return HealthCheck::warning('mail', 'Mail', 'Mail is not sent (mailer: '.($mailer === '' ? 'none' : $mailer).').');
        }

        return $from === ''
            ? HealthCheck::warning('mail', 'Mail', 'No sender address (MAIL_FROM_ADDRESS) is set.')
            : HealthCheck::ok('mail', 'Mail', "Mailer: {$mailer}.");
    }

    public function backups(): HealthCheck
    {
        try {
            $status = app(BackupStatus::class);
            $last = $status->lastSuccessfulAt();
            $healthy = $status->isHealthy();
        } catch (Throwable $e) {
            return HealthCheck::warning('backups', 'Backups', 'The backup status could not be read.', ['error' => class_basename($e)]);
        }

        if ($last === null) {
            return HealthCheck::warning('backups', 'Backups', 'No successful backup yet.');
        }

        $hours = (int) floor($last->diffInHours(CarbonImmutable::now(), true));
        $meta = ['last_backup' => $last->toIso8601String(), 'hours_ago' => $hours];

        if ($hours > self::BACKUP_STALE_HOURS) {
            return HealthCheck::warning('backups', 'Backups', "The last successful backup was {$hours} hours ago.", $meta);
        }

        return $healthy
            ? HealthCheck::ok('backups', 'Backups', "Last successful backup {$hours} hour(s) ago.", $meta)
            : HealthCheck::warning('backups', 'Backups', 'Backups need attention: see the Backups page.', $meta);
    }

    public static function bytes(int $bytes): string
    {
        foreach (['TB' => 1024 ** 4, 'GB' => 1024 ** 3, 'MB' => 1024 ** 2] as $unit => $size) {
            if ($bytes >= $size) {
                return number_format($bytes / $size, 1).' '.$unit;
            }
        }

        return number_format($bytes / 1024, 0).' KB';
    }
}
