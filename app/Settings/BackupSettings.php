<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BackupSettings extends Settings
{
    public const DESTINATION_LOCAL = 'local';

    public const DESTINATION_S3 = 's3';

    public const DESTINATION_GOOGLE = 'google';

    public bool $enabled;

    /** @var list<string> local, s3, google */
    public array $destinations;

    /** Daily run time, HH:MM in the app timezone. */
    public string $schedule_time;

    public int $keep_daily_days;

    public int $keep_weekly_weeks;

    public int $keep_monthly_months;

    /** Where failures are e-mailed (falls back to the contact e-mail). */
    public ?string $notify_email;

    /** Optional ZIP password (AES-256). */
    public ?string $archive_password;

    public ?string $s3_key;

    public ?string $s3_secret;

    public ?string $s3_region;

    public ?string $s3_bucket;

    /** Custom endpoint for S3-compatible storage (Cloudflare R2, Backblaze B2, MinIO…). */
    public ?string $s3_endpoint;

    public bool $s3_path_style;

    public ?string $s3_folder;

    /** Google service account key (JSON). */
    public ?string $google_service_account_json;

    public ?string $google_folder_id;

    public static function group(): string
    {
        return 'backups';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return ['archive_password', 's3_secret', 'google_service_account_json'];
    }

    /**
     * @return list<string>
     */
    public function destinationList(): array
    {
        $known = [self::DESTINATION_LOCAL, self::DESTINATION_S3, self::DESTINATION_GOOGLE];
        $chosen = array_values(array_intersect($known, array_map('strval', $this->destinations)));

        return $chosen === [] ? [self::DESTINATION_LOCAL] : $chosen;
    }
}
