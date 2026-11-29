<?php

namespace App\Services\Backups;

use App\Settings\BackupSettings;
use App\Settings\ContactSettings;
use App\Support\FormData;
use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDrive;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\Filesystem;
use Masbug\Flysystem\GoogleDriveAdapter;
use Throwable;

/**
 * Turns Settings → Backups into filesystem disks and spatie/laravel-backup configuration.
 *
 * Destinations that aren't usable (missing credentials, Google adapter not installed) are skipped;
 * if none is usable the local disk is used so backups still happen.
 */
class BackupDestinations
{
    public const DISK_LOCAL = 'backups';

    public const DISK_S3 = 'backup-s3';

    public const DISK_GOOGLE = 'backup-google';

    public const GOOGLE_PACKAGE = 'masbug/flysystem-google-drive-ext';

    public function __construct(private BackupSettings $settings, private ContactSettings $contact) {}

    public static function googleAvailable(): bool
    {
        return class_exists(GoogleDriveAdapter::class) && class_exists(GoogleClient::class);
    }

    public static function registerGoogleDriver(): void
    {
        if (! self::googleAvailable()) {
            return;
        }

        Storage::extend('google', function (mixed $app, array $config): FilesystemAdapter {
            $client = new GoogleClient;
            $client->setAuthConfig(FormData::from(json_decode(FormData::textOf($config['service_account'] ?? ''), true))->all());
            $client->addScope(GoogleDrive::DRIVE);

            $adapter = new GoogleDriveAdapter(new GoogleDrive($client), FormData::nullableTextOf($config['folder'] ?? null));

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }

    public function s3Configured(): bool
    {
        return filled($this->settings->s3_key) && filled($this->settings->s3_secret)
            && filled($this->settings->s3_bucket) && filled($this->settings->s3_region);
    }

    public function googleConfigured(): bool
    {
        return self::googleAvailable()
            && self::validServiceAccount($this->settings->google_service_account_json)
            && filled($this->settings->google_folder_id);
    }

    /**
     * A Google service account key must be JSON with a client e-mail and a private key.
     */
    public static function validServiceAccount(?string $json): bool
    {
        if (blank($json)) {
            return false;
        }

        $data = json_decode($json, true);

        return is_array($data)
            && is_string($data['client_email'] ?? null) && str_contains($data['client_email'], '@')
            && is_string($data['private_key'] ?? null) && str_contains($data['private_key'], 'PRIVATE KEY');
    }

    /**
     * Disks backups are written to, in the order chosen.
     *
     * @return list<string>
     */
    public function disks(): array
    {
        $disks = [];

        foreach ($this->settings->destinationList() as $destination) {
            $disk = match ($destination) {
                BackupSettings::DESTINATION_S3 => $this->s3Configured() ? self::DISK_S3 : null,
                BackupSettings::DESTINATION_GOOGLE => $this->googleConfigured() ? self::DISK_GOOGLE : null,
                default => self::DISK_LOCAL,
            };

            if ($disk !== null && ! in_array($disk, $disks, true)) {
                $disks[] = $disk;
            }
        }

        return $disks === [] ? [self::DISK_LOCAL] : $disks;
    }

    /**
     * Why a chosen destination is skipped, keyed by destination (empty when all are usable).
     *
     * @return array<string, string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach ($this->settings->destinationList() as $destination) {
            if ($destination === BackupSettings::DESTINATION_S3 && ! $this->s3Configured()) {
                $problems[$destination] = 'S3 is chosen but the access key, secret, region or bucket is missing.';
            }

            if ($destination === BackupSettings::DESTINATION_GOOGLE) {
                if (! self::googleAvailable()) {
                    $problems[$destination] = 'Google Drive needs an extra package on the server: composer require '.self::GOOGLE_PACKAGE;
                } elseif (! $this->googleConfigured()) {
                    $problems[$destination] = 'Google Drive is chosen but the service account key or folder ID is missing or invalid.';
                }
            }
        }

        return $problems;
    }

    public static function label(string $disk): string
    {
        return match ($disk) {
            self::DISK_S3 => 'S3',
            self::DISK_GOOGLE => 'Google Drive',
            default => 'This server',
        };
    }

    /**
     * Configure the destination disks and spatie/laravel-backup from the settings.
     */
    public function apply(): void
    {
        config([
            'filesystems.disks.'.self::DISK_S3 => array_filter([
                'driver' => 's3',
                'key' => $this->settings->s3_key,
                'secret' => $this->settings->s3_secret,
                'region' => $this->settings->s3_region,
                'bucket' => $this->settings->s3_bucket,
                'endpoint' => $this->settings->s3_endpoint ?: null,
                'use_path_style_endpoint' => $this->settings->s3_path_style,
                'root' => trim((string) $this->settings->s3_folder, '/') ?: null,
                'visibility' => 'private',
                'throw' => true,
            ], fn (mixed $value): bool => $value !== null),
            'filesystems.disks.'.self::DISK_GOOGLE => [
                'driver' => 'google',
                'service_account' => $this->settings->google_service_account_json,
                'folder' => $this->settings->google_folder_id,
                'throw' => true,
            ],
            'backup.backup.destination.disks' => $this->disks(),
            'backup.monitor_backups.0.disks' => $this->disks(),
            'backup.backup.password' => filled($this->settings->archive_password) ? $this->settings->archive_password : config('backup.backup.password'),
            'backup.cleanup.default_strategy.keep_all_backups_for_days' => 1,
            'backup.cleanup.default_strategy.keep_daily_backups_for_days' => max(1, $this->settings->keep_daily_days),
            'backup.cleanup.default_strategy.keep_weekly_backups_for_weeks' => max(0, $this->settings->keep_weekly_weeks),
            'backup.cleanup.default_strategy.keep_monthly_backups_for_months' => max(0, $this->settings->keep_monthly_months),
            'backup.cleanup.default_strategy.keep_yearly_backups_for_years' => 1,
            'backup.notifications.mail.to' => $this->notifyEmail(),
        ]);
    }

    /**
     * Where problems are e-mailed: Settings → Backups, else the contact e-mail, else the mail "from" address.
     */
    public function notifyEmail(): string
    {
        foreach ([$this->settings->notify_email, $this->contact->email, config('mail.from.address')] as $candidate) {
            if (is_string($candidate) && filter_var($candidate, FILTER_VALIDATE_EMAIL) !== false) {
                return $candidate;
            }
        }

        return 'backups@localhost.localdomain';
    }

    /**
     * Write, read back and delete a small file on a destination disk.
     *
     * @return array{ok: bool, message: string}
     */
    public function test(string $disk): array
    {
        $this->apply();
        $file = 'connection-test-'.Str::random(8).'.txt';

        try {
            $storage = Storage::build(FormData::from(config('filesystems.disks.'.$disk))->all());
            $storage->put($file, 'ok');
            $ok = $storage->get($file) === 'ok';
            $storage->delete($file);

            return ['ok' => $ok, 'message' => $ok ? self::label($disk).' is reachable and writable.' : self::label($disk).' did not return the test file.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => self::label($disk).': '.Str::limit($e->getMessage(), 200)];
        }
    }
}
