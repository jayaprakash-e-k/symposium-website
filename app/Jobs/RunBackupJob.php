<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Backups\BackupDestinations;
use App\Support\AuditLogger;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Spatie\Backup\Config\Config;

/**
 * Runs `backup:run` (database + uploads) to the destinations chosen in Settings → Backups.
 */
class RunBackupJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const RUNNING_KEY = 'backups.running';

    public int $timeout = 3600;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public ?int $requestedBy = null) {}

    public static function isRunning(): bool
    {
        return Cache::has(self::RUNNING_KEY);
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function handle(BackupDestinations $destinations): array
    {
        Cache::put(self::RUNNING_KEY, now()->toIso8601String(), now()->addHour());

        try {
            $destinations->apply();
            app()->forgetInstance(Config::class);

            $exitCode = Artisan::call('backup:run');
            $output = Str::limit(trim(Artisan::output()), 2000);
            $ok = $exitCode === 0 && ! str_contains($output, 'Backup failed');

            AuditLogger::log(
                AuditLogger::LOG_SECURITY,
                $ok ? 'backup_run' : 'backup_failed',
                $ok ? 'Backup created' : 'Backup failed',
                null,
                ['disks' => $destinations->disks(), 'requested_by' => $this->requestedBy],
                $this->requestedBy !== null ? User::query()->find($this->requestedBy) : null,
            );

            return ['ok' => $ok, 'output' => $output];
        } finally {
            Cache::forget(self::RUNNING_KEY);
        }
    }
}
