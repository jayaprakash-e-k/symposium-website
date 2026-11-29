<?php

namespace App\Services\Backups;

use App\Settings\BackupSettings;
use Throwable;

/**
 * Schedule values from Settings → Backups, safe to read before the settings table exists.
 */
final class BackupSchedule
{
    public const DEFAULT_TIME = '02:30';

    public static function enabled(): bool
    {
        try {
            return app(BackupSettings::class)->enabled;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Daily run time as HH:MM (falls back to 02:30 when unset or invalid).
     */
    public static function time(): string
    {
        try {
            $time = app(BackupSettings::class)->schedule_time;
        } catch (Throwable) {
            return self::DEFAULT_TIME;
        }

        return self::validTime($time) ? $time : self::DEFAULT_TIME;
    }

    /**
     * Cleanup runs 15 minutes before the backup.
     */
    public static function cleanupTime(): string
    {
        [$hour, $minute] = array_map('intval', explode(':', self::time()));
        $minutes = ($hour * 60 + $minute - 15 + 1440) % 1440;

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public static function validTime(string $time): bool
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
    }
}
