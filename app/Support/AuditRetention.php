<?php

namespace App\Support;

use App\Settings\SecuritySettings;
use Throwable;

/**
 * How many days audit log entries are kept (Settings → Security).
 */
class AuditRetention
{
    public const MIN_DAYS = 30;

    public const MAX_DAYS = 3650;

    public static function days(): int
    {
        try {
            $days = app(SecuritySettings::class)->activity_log_retention_days;
        } catch (Throwable) {
            $days = FormData::intOf(config('activitylog.delete_records_older_than_days'), 365);
        }

        return max(self::MIN_DAYS, min(self::MAX_DAYS, $days));
    }
}
