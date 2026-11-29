<?php

namespace App\Filament\Pages;

use App\Jobs\RunBackupJob;
use App\Services\Backups\BackupDestinations;
use App\Services\Backups\BackupSchedule;
use App\Services\Backups\BackupStatus;
use App\Settings\BackupSettings;
use App\Support\AuditLogger;
use App\Support\CurrentUser;
use App\Support\FormData;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Backups of the database and uploads: list, download, delete, run now, and where/when they are made.
 *
 * @property-read array{last: ?string, healthy: bool, problems: list<string>, destinations: list<string>, running: bool, schedule: string, enabled: bool} $summary
 */
class Backups extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.backups';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 98;

    protected static ?string $title = 'Backups';

    protected static ?string $slug = 'backups';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('backups.view');
    }

    public static function canManage(): bool
    {
        return (bool) auth()->user()?->can('backups.manage');
    }

    public function getSubheading(): ?string
    {
        return 'Copies of the database and uploaded files (papers, photos, signatures), made automatically every day.';
    }

    /**
     * @return array{last: ?string, healthy: bool, problems: list<string>, destinations: list<string>, running: bool, schedule: string, enabled: bool}
     */
    #[Computed]
    public function summary(): array
    {
        $status = app(BackupStatus::class);
        $destinations = app(BackupDestinations::class);
        $last = $status->lastSuccessfulAt();

        return [
            'last' => $last?->timezone(FormData::textOf(config('app.timezone'), 'UTC'))->format('d M Y, h:i A'),
            'healthy' => $status->isHealthy(),
            'problems' => [...array_values($destinations->problems()), ...$status->problems()],
            'destinations' => array_map(BackupDestinations::label(...), $destinations->disks()),
            'running' => RunBackupJob::isRunning(),
            'schedule' => BackupSchedule::time(),
            'enabled' => BackupSchedule::enabled(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => app(BackupStatus::class)->backups()
                ->mapWithKeys(fn (array $row): array => [base64_encode($row['disk'].'|'.$row['path']) => [
                    'disk' => $row['disk'],
                    'destination' => $row['destination'],
                    'path' => $row['path'],
                    'file' => basename($row['path']),
                    'date' => $row['date'],
                    'size' => $row['size'],
                ]])
                ->all())
            ->columns([
                TextColumn::make('date')->label('Created')->dateTime('d M Y, h:i A'),
                TextColumn::make('file')->label('File')->fontFamily('mono')->size('sm'),
                TextColumn::make('destination')->badge()->color('gray'),
                TextColumn::make('size')->formatStateUsing(fn (mixed $state): string => Number::fileSize(FormData::numberOf($state), 1))->alignEnd(),
            ])
            ->recordActions([
                Action::make('download')->label('Download')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->action(fn (array $record): ?StreamedResponse => $this->download(FormData::textOf($record['disk'] ?? ''), FormData::textOf($record['path'] ?? ''))),
                Action::make('delete')->label('Delete')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->visible(fn (): bool => static::canManage())
                    ->requiresConfirmation()
                    ->modalDescription('This backup file is deleted permanently from its destination.')
                    ->action(fn (array $record) => $this->deleteBackup(FormData::textOf($record['disk'] ?? ''), FormData::textOf($record['path'] ?? ''))),
            ])
            ->emptyStateHeading('No backups yet')
            ->emptyStateDescription('The first one is made tonight at '.BackupSchedule::time().', or choose "Back up now".')
            ->paginated([10, 25, 50]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('runNow')->label('Back up now')->icon(Heroicon::OutlinedPlayCircle)
                ->visible(fn (): bool => static::canManage())
                ->disabled(fn (): bool => RunBackupJob::isRunning())
                ->requiresConfirmation()
                ->modalDescription('Backs up the database and uploaded files now. On a large site this can take a few minutes.')
                ->action(fn () => $this->runNow()),
            Action::make('testDestinations')->label('Test destinations')->icon(Heroicon::OutlinedSignal)->color('gray')
                ->visible(fn (): bool => static::canManage())
                ->action(fn () => $this->testDestinations()),
            Action::make('settings')->label('Settings')->icon(Heroicon::OutlinedCog6Tooth)->color('gray')
                ->visible(fn (): bool => static::canManage())
                ->slideOver()
                ->modalHeading('Backup settings')
                ->fillForm(fn (): array => $this->settingsFormData())
                ->schema($this->settingsSchema())
                ->action(fn (array $data) => $this->saveSettings($data)),
        ];
    }

    public function runNow(): void
    {
        abort_unless(static::canManage(), 403);

        $job = new RunBackupJob(CurrentUser::get()->id);

        if (config('queue.default') !== 'sync') {
            dispatch($job);
            Notification::make()->info()->title('Backup started')->body('It runs in the background; refresh this page in a few minutes.')->send();

            return;
        }

        $result = $job->handle(app(BackupDestinations::class));
        unset($this->summary);
        $this->resetTable();

        $result['ok']
            ? Notification::make()->success()->title('Backup created')->send()
            : Notification::make()->danger()->title('Backup failed')->body('See the server log for details. Make sure mysqldump is installed and the destinations work ("Test destinations").')->persistent()->send();
    }

    public function testDestinations(): void
    {
        abort_unless(static::canManage(), 403);

        $destinations = app(BackupDestinations::class);

        foreach ($destinations->problems() as $problem) {
            Notification::make()->warning()->title('Skipped')->body($problem)->persistent()->send();
        }

        foreach ($destinations->disks() as $disk) {
            $result = $destinations->test($disk);

            Notification::make()
                ->title($result['ok'] ? 'Destination OK' : 'Destination failed')
                ->body($result['message'])
                ->status($result['ok'] ? 'success' : 'danger')
                ->send();
        }
    }

    public function download(string $disk, string $path): ?StreamedResponse
    {
        $backup = app(BackupStatus::class)->find($disk, $path);

        if ($backup === null) {
            Notification::make()->danger()->title('Backup not found')->send();

            return null;
        }

        AuditLogger::log(AuditLogger::LOG_SECURITY, 'backup_downloaded', 'Backup downloaded', null, ['disk' => $disk, 'file' => basename($path)]);

        return response()->streamDownload(function () use ($backup): void {
            $stream = $backup->stream();
            fpassthru($stream);
            fclose($stream);
        }, basename($path), ['Content-Type' => 'application/zip']);
    }

    public function deleteBackup(string $disk, string $path): void
    {
        abort_unless(static::canManage(), 403);

        $backup = app(BackupStatus::class)->find($disk, $path);

        if ($backup === null) {
            Notification::make()->danger()->title('Backup not found')->send();

            return;
        }

        $backup->delete();
        AuditLogger::log(AuditLogger::LOG_SECURITY, 'backup_deleted', 'Backup deleted', null, ['disk' => $disk, 'file' => basename($path)]);

        unset($this->summary);
        Notification::make()->success()->title('Backup deleted')->send();
    }

    /**
     * @return array<string, mixed>
     */
    public function settingsFormData(): array
    {
        $settings = app(BackupSettings::class);

        return [
            'enabled' => $settings->enabled,
            'destinations' => $settings->destinationList(),
            'schedule_time' => $settings->schedule_time,
            'keep_daily_days' => $settings->keep_daily_days,
            'keep_weekly_weeks' => $settings->keep_weekly_weeks,
            'keep_monthly_months' => $settings->keep_monthly_months,
            'notify_email' => $settings->notify_email,
            's3_key' => $settings->s3_key,
            's3_region' => $settings->s3_region,
            's3_bucket' => $settings->s3_bucket,
            's3_endpoint' => $settings->s3_endpoint,
            's3_path_style' => $settings->s3_path_style,
            's3_folder' => $settings->s3_folder,
            'google_folder_id' => $settings->google_folder_id,
        ];
    }

    /**
     * @return array<Component|Field>
     */
    public function settingsSchema(): array
    {
        $googleAvailable = BackupDestinations::googleAvailable();
        $secretHelp = 'Leave empty to keep the saved value.';

        return [
            Section::make('Schedule')->columns(2)->schema([
                Toggle::make('enabled')->label('Automatic daily backups')->inline(false)->columnSpanFull(),
                TimePicker::make('schedule_time')->label('Time of day')->seconds(false)->required()
                    ->helperText('Server time. Needs the scheduler cron entry (see DEPLOY.md).'),
                TextInput::make('notify_email')->label('E-mail problems to')->email()->maxLength(150)
                    ->helperText('Defaults to the contact e-mail.'),
                TextInput::make('archive_password')->label('Archive password (optional)')->password()->revealable()->maxLength(100)
                    ->helperText('Encrypts the ZIP files (AES-256). Store it somewhere safe: backups can\'t be opened without it. '.$secretHelp)
                    ->columnSpanFull(),
            ]),
            Section::make('Keep')->columns(3)->description('Older backups are thinned out automatically; the newest is never deleted.')->schema([
                TextInput::make('keep_daily_days')->label('Daily backups for (days)')->numeric()->integer()->minValue(1)->maxValue(365)->required(),
                TextInput::make('keep_weekly_weeks')->label('Then weekly for (weeks)')->numeric()->integer()->minValue(0)->maxValue(104)->required(),
                TextInput::make('keep_monthly_months')->label('Then monthly for (months)')->numeric()->integer()->minValue(0)->maxValue(60)->required(),
            ]),
            Section::make('Destinations')->schema([
                CheckboxList::make('destinations')->required()->live()
                    ->options([
                        BackupSettings::DESTINATION_LOCAL => 'This server (storage/app/backups)',
                        BackupSettings::DESTINATION_S3 => 'Amazon S3 or S3-compatible (Cloudflare R2, Backblaze B2, MinIO)',
                        BackupSettings::DESTINATION_GOOGLE => 'Google Drive',
                    ])
                    ->disableOptionWhen(fn (string $value): bool => $value === BackupSettings::DESTINATION_GOOGLE && ! $googleAvailable)
                    ->descriptions([
                        BackupSettings::DESTINATION_LOCAL => 'Protects against mistakes, not against losing the server. Add an off-site destination too.',
                        BackupSettings::DESTINATION_GOOGLE => $googleAvailable
                            ? 'Uses a Google service account with access to a Drive folder.'
                            : 'Needs an extra package on the server first: composer require '.BackupDestinations::GOOGLE_PACKAGE,
                    ]),
            ]),
            Section::make('S3')->columns(2)
                ->visible(fn (Get $get): bool => in_array(BackupSettings::DESTINATION_S3, FormData::from(['d' => $get('destinations')])->strings('d'), true))
                ->schema([
                    TextInput::make('s3_key')->label('Access key ID')->maxLength(200),
                    TextInput::make('s3_secret')->label('Secret access key')->password()->revealable()->maxLength(200)->helperText($secretHelp),
                    TextInput::make('s3_region')->label('Region')->maxLength(50)->placeholder('ap-south-1 (use "auto" for R2)'),
                    TextInput::make('s3_bucket')->label('Bucket')->maxLength(100),
                    TextInput::make('s3_endpoint')->label('Endpoint (S3-compatible only)')->url()->maxLength(255)
                        ->placeholder('https://<account>.r2.cloudflarestorage.com'),
                    TextInput::make('s3_folder')->label('Folder in the bucket')->maxLength(100)->placeholder('symposium-backups'),
                    Toggle::make('s3_path_style')->label('Path-style URLs (MinIO, some providers)')->inline(false),
                ]),
            Section::make('Google Drive')->columns(1)
                ->visible(fn (Get $get): bool => $googleAvailable && in_array(BackupSettings::DESTINATION_GOOGLE, FormData::from(['d' => $get('destinations')])->strings('d'), true))
                ->schema([
                    Textarea::make('google_service_account_json')->label('Service account key (JSON)')->rows(4)
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && ! BackupDestinations::validServiceAccount(FormData::textOf($value))) {
                                $fail('Paste the whole JSON key of a Google service account (it contains client_email and private_key).');
                            }
                        })
                        ->helperText('Share the Drive folder with the service account\'s e-mail. '.$secretHelp),
                    TextInput::make('google_folder_id')->label('Folder ID')->maxLength(200)
                        ->helperText('The part after /folders/ in the folder\'s address.'),
                ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSettings(array $data): void
    {
        abort_unless(static::canManage(), 403);

        $form = FormData::from($data);
        $settings = app(BackupSettings::class);

        $settings->enabled = $form->bool('enabled');
        $settings->destinations = array_values(array_intersect(
            [BackupSettings::DESTINATION_LOCAL, BackupSettings::DESTINATION_S3, BackupSettings::DESTINATION_GOOGLE],
            $form->strings('destinations'),
        )) ?: [BackupSettings::DESTINATION_LOCAL];
        $time = substr($form->string('schedule_time'), 0, 5);
        $settings->schedule_time = BackupSchedule::validTime($time) ? $time : BackupSchedule::DEFAULT_TIME;
        $settings->keep_daily_days = max(1, min(365, $form->int('keep_daily_days', 7)));
        $settings->keep_weekly_weeks = max(0, min(104, $form->int('keep_weekly_weeks', 4)));
        $settings->keep_monthly_months = max(0, min(60, $form->int('keep_monthly_months', 3)));
        $settings->notify_email = $form->nullableString('notify_email');

        $settings->s3_key = $form->nullableString('s3_key');
        $settings->s3_region = $form->nullableString('s3_region');
        $settings->s3_bucket = $form->nullableString('s3_bucket');
        $settings->s3_endpoint = $form->nullableString('s3_endpoint');
        $settings->s3_path_style = $form->bool('s3_path_style');
        $settings->s3_folder = $form->nullableString('s3_folder');
        $settings->google_folder_id = $form->nullableString('google_folder_id');

        // Secrets: an empty field keeps the saved value.
        foreach (['archive_password', 's3_secret', 'google_service_account_json'] as $secret) {
            if (($value = $form->nullableString($secret)) !== null) {
                $settings->{$secret} = $value;
            }
        }

        $settings->save();
        unset($this->summary);

        Notification::make()->success()->title('Backup settings saved')->send();
    }
}
