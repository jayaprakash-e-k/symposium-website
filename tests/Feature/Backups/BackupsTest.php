<?php

namespace Tests\Feature\Backups;

use App\Enums\Role as RoleEnum;
use App\Filament\Pages\Backups;
use App\Models\User;
use App\Services\Backups\BackupDestinations;
use App\Services\Backups\BackupSchedule;
use App\Services\Backups\BackupStatus;
use App\Settings\BackupSettings;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackupsTest extends TestCase
{
    use RefreshDatabase;

    private string $sourceDir;

    protected function setUp(): void
    {
        parent::setUp();

        // The test database is in-memory SQLite (not dumpable): back up a small folder instead.
        $this->sourceDir = storage_path('framework/testing/backup-source-'.uniqid());
        File::ensureDirectoryExists($this->sourceDir);
        File::put($this->sourceDir.'/paper.pdf', '%PDF-1.4 test');
        config([
            'backup.backup.source.databases' => [],
            'backup.backup.source.files.include' => [$this->sourceDir],
            'backup.backup.source.files.exclude' => [],
            'backup.backup.source.files.relative_path' => $this->sourceDir,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->sourceDir);

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function backupKey(): string
    {
        $row = app(BackupStatus::class)->backups()->firstOrFail();

        return base64_encode($row['disk'].'|'.$row['path']);
    }

    public function test_only_users_with_backup_permissions_can_open_the_page_and_act(): void
    {
        $coordinator = User::factory()->create();
        $coordinator->assignRole(RoleEnum::Coordinator->value);
        $this->actingAs($coordinator)->get(Backups::getUrl())->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->assignRole(Role::findOrCreate('Backup viewer')->givePermissionTo(['panel.access', 'backups.view']));
        $this->actingAs($viewer)->get(Backups::getUrl())->assertOk()->assertSee('Last backup');

        Livewire::actingAs($viewer)->test(Backups::class)
            ->assertActionHidden('runNow')
            ->assertActionHidden('settings');

        $this->actingAs($this->admin())->get(Backups::getUrl())->assertOk();
    }

    public function test_back_up_now_creates_an_archive_that_can_be_downloaded_and_deleted(): void
    {
        Storage::fake(BackupDestinations::DISK_LOCAL);
        $this->actingAs($this->admin());

        Livewire::test(Backups::class)->callAction('runNow')->assertNotified('Backup created');

        $files = Storage::disk(BackupDestinations::DISK_LOCAL)->allFiles();
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.zip', $files[0]);
        $this->assertNotNull(app(BackupStatus::class)->lastSuccessfulAt());
        $this->assertTrue(Activity::query()->where('event', 'backup_run')->exists());

        $key = $this->backupKey();
        Livewire::test(Backups::class)->callTableAction('download', $key)->assertFileDownloaded(basename($files[0]));
        $this->assertTrue(Activity::query()->where('event', 'backup_downloaded')->exists());

        Livewire::test(Backups::class)->callTableAction('delete', $key)->assertNotified('Backup deleted');
        $this->assertSame([], Storage::disk(BackupDestinations::DISK_LOCAL)->allFiles());
        $this->assertTrue(Activity::query()->where('event', 'backup_deleted')->exists());
    }

    public function test_paths_from_the_browser_are_never_trusted(): void
    {
        Storage::fake(BackupDestinations::DISK_LOCAL);
        Storage::disk('local')->put('secret.txt', 'x');

        $status = app(BackupStatus::class);

        $this->assertNull($status->find(BackupDestinations::DISK_LOCAL, '../private/secret.txt'));
        $this->assertNull($status->find('local', 'secret.txt'), 'only backup destinations are searched');
    }

    public function test_settings_save_with_encrypted_secrets_and_blank_secrets_keep_the_saved_value(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Backups::class)->callAction('settings', [
            'enabled' => true, 'destinations' => ['local', 's3'], 'schedule_time' => '03:45',
            'keep_daily_days' => 10, 'keep_weekly_weeks' => 2, 'keep_monthly_months' => 1,
            'notify_email' => 'it@college.edu', 'archive_password' => 'zip-pass-123',
            's3_key' => 'AKIATEST', 's3_secret' => 'super-secret-value', 's3_region' => 'auto',
            's3_bucket' => 'college-backups', 's3_endpoint' => 'https://acc.r2.cloudflarestorage.com', 's3_path_style' => false, 's3_folder' => 'symposium',
        ])->assertHasNoActionErrors();

        $settings = app(BackupSettings::class)->refresh();
        $this->assertSame('super-secret-value', $settings->s3_secret);
        $this->assertSame('03:45', $settings->schedule_time);
        $this->assertStringNotContainsString('super-secret-value', (string) DB::table('settings')->where('group', 'backups')->where('name', 's3_secret')->value('payload'));
        $this->assertStringNotContainsString('zip-pass-123', (string) DB::table('settings')->where('group', 'backups')->where('name', 'archive_password')->value('payload'));

        Livewire::test(Backups::class)->callAction('settings', [
            'enabled' => true, 'destinations' => ['local', 's3'], 'schedule_time' => '03:45',
            'keep_daily_days' => 10, 'keep_weekly_weeks' => 2, 'keep_monthly_months' => 1,
            's3_key' => 'AKIATEST', 's3_secret' => '', 's3_region' => 'auto', 's3_bucket' => 'college-backups',
        ])->assertHasNoActionErrors();

        $this->assertSame('super-secret-value', app(BackupSettings::class)->refresh()->s3_secret);
    }

    public function test_destinations_follow_the_settings_and_fall_back_to_this_server(): void
    {
        $this->settings(BackupSettings::class, ['destinations' => ['s3']]);
        $destinations = app(BackupDestinations::class);

        $this->assertSame([BackupDestinations::DISK_LOCAL], $destinations->disks());
        $this->assertArrayHasKey('s3', $destinations->problems());

        $this->settings(BackupSettings::class, ['destinations' => ['local', 's3'], 's3_key' => 'AKIA', 's3_secret' => 'secret', 's3_region' => 'auto', 's3_bucket' => 'bucket', 's3_folder' => '/backups/']);
        $destinations = app(BackupDestinations::class);
        $destinations->apply();

        $this->assertSame([BackupDestinations::DISK_LOCAL, BackupDestinations::DISK_S3], $destinations->disks());
        $this->assertSame([BackupDestinations::DISK_LOCAL, BackupDestinations::DISK_S3], config('backup.backup.destination.disks'));
        $this->assertSame('bucket', config('filesystems.disks.backup-s3.bucket'));
        $this->assertSame('backups', config('filesystems.disks.backup-s3.root'));
        $this->assertSame([], $destinations->problems());
    }

    public function test_google_drive_is_optional_and_explains_the_extra_package(): void
    {
        $this->assertFalse(BackupDestinations::googleAvailable());

        $this->settings(BackupSettings::class, ['destinations' => ['google']]);
        $destinations = app(BackupDestinations::class);

        $this->assertSame([BackupDestinations::DISK_LOCAL], $destinations->disks());
        $this->assertStringContainsString('composer require '.BackupDestinations::GOOGLE_PACKAGE, $destinations->problems()['google']);

        $this->assertFalse(BackupDestinations::validServiceAccount('{"foo": 1}'));
        $this->assertFalse(BackupDestinations::validServiceAccount('not json'));
        $this->assertTrue(BackupDestinations::validServiceAccount((string) json_encode(['client_email' => 'svc@project.iam.gserviceaccount.com', 'private_key' => "-----BEGIN PRIVATE KEY-----\nabc\n-----END PRIVATE KEY-----\n"])));
    }

    public function test_the_daily_backup_runs_at_the_configured_time_and_can_be_switched_off(): void
    {
        $this->settings(BackupSettings::class, ['schedule_time' => '03:45', 'enabled' => true]);

        // The schedule is built from these when `schedule:run` starts (every minute, from cron).
        $this->assertSame('03:45', BackupSchedule::time());
        $this->assertSame('03:30', BackupSchedule::cleanupTime());

        Artisan::call('schedule:list');
        $schedule = Artisan::output();
        $this->assertStringContainsString('backup:clean', $schedule);
        $this->assertStringContainsString('backup:run', $schedule);
        $this->assertStringContainsString('backup:monitor', $schedule);

        $event = collect(app(Schedule::class)->events())->firstOrFail(fn (Event $event): bool => $event->description === 'backup:run');
        $this->assertTrue($event->filtersPass($this->app));

        $this->settings(BackupSettings::class, ['enabled' => false]);
        $this->assertFalse($event->filtersPass($this->app));

        $this->settings(BackupSettings::class, ['schedule_time' => 'nonsense']);
        $this->assertSame(BackupSchedule::DEFAULT_TIME, BackupSchedule::time());
    }
}
