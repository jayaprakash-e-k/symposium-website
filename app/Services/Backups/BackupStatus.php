<?php

namespace App\Services\Backups;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Tasks\Monitor\BackupDestinationStatus;
use Spatie\Backup\Tasks\Monitor\BackupDestinationStatusFactory;
use Throwable;

/**
 * Backups across all configured destinations, and their health (spatie/laravel-backup's monitor checks:
 * newest backup at most a day old, total size within limits).
 */
class BackupStatus
{
    public function __construct(private BackupDestinations $destinations) {}

    /**
     * Newest backup on any destination, or null when there is none (or no destination is reachable).
     */
    public function lastSuccessfulAt(): ?CarbonImmutable
    {
        $newest = $this->backups()->first();

        return $newest === null ? null : CarbonImmutable::instance($newest['date']);
    }

    /**
     * True when every destination is reachable and passes the monitor checks.
     */
    public function isHealthy(): bool
    {
        $statuses = $this->statuses();

        return $statuses->isNotEmpty() && $statuses->every(fn (BackupDestinationStatus $status): bool => $status->isHealthy());
    }

    /**
     * Problems found by the monitor checks, e.g. "The latest backup is too old".
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach ($this->statuses() as $status) {
            if (! $status->isHealthy()) {
                $label = BackupDestinations::label($status->backupDestination()->diskName());
                $failure = $status->getHealthCheckFailure();
                $problems[] = $label.': '.($failure === null ? 'unreachable' : $failure->exception()->getMessage());
            }
        }

        return $problems;
    }

    /**
     * Every backup, newest first.
     *
     * @return Collection<int, array{disk: string, destination: string, path: string, date: \DateTimeInterface, size: float}>
     */
    public function backups(): Collection
    {
        $this->prepare();
        $rows = collect();

        foreach ($this->destinationsForBackups() as $destination) {
            try {
                foreach ($destination->backups() as $backup) {
                    /** @var Backup $backup */
                    $rows->push([
                        'disk' => $destination->diskName(),
                        'destination' => BackupDestinations::label($destination->diskName()),
                        'path' => $backup->path(),
                        'date' => $backup->date(),
                        'size' => $backup->sizeInBytes(),
                    ]);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $rows->sortByDesc(fn (array $row): int => $row['date']->getTimestamp())->values();
    }

    /**
     * The backup with this path on this disk, if it exists (never trusts paths from the browser).
     */
    public function find(string $disk, string $path): ?Backup
    {
        $this->prepare();

        if (! in_array($disk, $this->destinations->disks(), true)) {
            return null;
        }

        $destination = BackupDestination::create($disk, $this->backupName());

        foreach ($destination->backups() as $backup) {
            /** @var Backup $backup */
            if ($backup->path() === $path) {
                return $backup;
            }
        }

        return null;
    }

    public function backupName(): string
    {
        return app(Config::class)->backup->name;
    }

    /**
     * @return Collection<int, BackupDestinationStatus>
     */
    private function statuses(): Collection
    {
        $this->prepare();

        try {
            return BackupDestinationStatusFactory::createForMonitorConfig(app(Config::class)->monitoredBackups);
        } catch (Throwable $e) {
            report($e);

            return collect();
        }
    }

    /**
     * @return list<BackupDestination>
     */
    private function destinationsForBackups(): array
    {
        return array_map(fn (string $disk): BackupDestination => BackupDestination::create($disk, $this->backupName()), $this->destinations->disks());
    }

    /**
     * Apply the latest settings and rebuild the package's (request-scoped) configuration.
     */
    private function prepare(): void
    {
        $this->destinations->apply();
        app()->forgetInstance(Config::class);
    }
}
