<?php

namespace App\Filament\Pages;

use App\Services\Health\HealthCheck;
use App\Services\Health\HealthChecker;
use App\Services\MaintenanceCommands;
use App\Services\UpdateChecker;
use App\Support\CurrentUser;
use App\Support\FormData;
use Composer\InstalledVersions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\File;
use Livewire\Attributes\Computed;
use Throwable;
use UnitEnum;

/**
 * Version info, release checks against the open-source repository, and whitelisted maintenance commands.
 *
 * @property-read array<string, mixed> $update
 * @property-read array<int, array{label: string, value: string, warning?: bool}> $environment
 * @property-read array{status: string, checks: list<array{key: string, label: string, status: string, message: string, meta: array<string, scalar|null>}>} $health
 * @property-read array<string, array{label: string, command: string, arguments: array<string, mixed>, description: string, destructive: bool, icon: string}> $commands
 */
class System extends Page
{
    protected string $view = 'filament.pages.system';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'System & updates';

    protected static ?string $title = 'System & updates';

    protected static ?string $slug = 'system';

    /**
     * Output of the last maintenance command, shown under the commands.
     *
     * @var array{key: string, label: string, exit_code: int, output: string}|null
     */
    public ?array $lastRun = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('system.maintenance');
    }

    public function getSubheading(): ?string
    {
        return 'Check for new releases of the open-source project and run safe maintenance tasks.';
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function update(): array
    {
        return app(UpdateChecker::class)->check();
    }

    /**
     * Health checks (same as /health), shown only to users with 'system.health'.
     *
     * @return array{status: string, checks: list<array{key: string, label: string, status: string, message: string, meta: array<string, scalar|null>}>}
     */
    #[Computed]
    public function health(): array
    {
        $checks = app(HealthChecker::class)->run();

        return [
            'status' => HealthChecker::overall($checks),
            'checks' => array_map(fn (HealthCheck $check): array => $check->toArray(), $checks),
        ];
    }

    public function canSeeHealth(): bool
    {
        return CurrentUser::get()->can('system.health');
    }

    /**
     * @return array<int, array{label: string, value: string, warning?: bool}>
     */
    #[Computed]
    public function environment(): array
    {
        $production = app()->isProduction();
        $debug = (bool) config('app.debug');

        return [
            ['label' => 'Installed version', 'value' => app(UpdateChecker::class)->currentVersion()],
            ['label' => 'PHP', 'value' => PHP_VERSION],
            ['label' => 'Laravel', 'value' => app()->version()],
            ['label' => 'Filament', 'value' => $this->packageVersion('filament/filament')],
            ['label' => 'Environment', 'value' => app()->environment()],
            ['label' => 'Debug mode', 'value' => $debug ? 'On' : 'Off', 'warning' => $debug && $production],
            ['label' => 'Queue', 'value' => FormData::textOf(config('queue.default'))],
            ['label' => 'Mail transport', 'value' => FormData::textOf(config('mail.default'))],
            ['label' => 'Public storage link', 'value' => File::exists(public_path('storage')) ? 'Present' : 'Missing', 'warning' => ! File::exists(public_path('storage'))],
            $this->writableFoldersRow(),
            ['label' => 'Scheduler', 'value' => 'Not tracked — make sure cron runs `php artisan schedule:run` every minute'],
        ];
    }

    /**
     * Folders PHP must be able to write to (checked as the web server's user, since this page runs in a web request).
     *
     * @return list<string>
     */
    public static function unwritableFolders(): array
    {
        $folders = [
            'storage/framework/views' => storage_path('framework/views'),
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/logs' => storage_path('logs'),
            'storage/app/public' => storage_path('app/public'),
            'storage/app/private' => storage_path('app/private'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        return array_keys(array_filter($folders, fn (string $path): bool => ! is_dir($path) || ! is_writable($path)));
    }

    /**
     * @return array{label: string, value: string, warning: bool}
     */
    private function writableFoldersRow(): array
    {
        $unwritable = self::unwritableFolders();

        return [
            'label' => 'Writable folders',
            'value' => $unwritable === [] ? 'OK' : 'Not writable by the web server: '.implode(', ', $unwritable).' (see DEPLOY.md → File permissions)',
            'warning' => $unwritable !== [],
        ];
    }

    /**
     * @return array<string, array{label: string, command: string, arguments: array<string, mixed>, description: string, destructive: bool, icon: string}>
     */
    #[Computed]
    public function commands(): array
    {
        return app(MaintenanceCommands::class)->all();
    }

    /**
     * @return list<string>
     */
    public function updateSteps(string $tag): array
    {
        $tag = preg_replace('/[^A-Za-z0-9._-]/', '', $tag);

        return [
            'php artisan down',
            "git fetch --tags && git checkout {$tag}",
            'composer install --no-dev --optimize-autoloader',
            'npm ci && npm run build',
            'php artisan migrate --force',
            'php artisan permissions:sync',
            'php artisan optimize',
            'php artisan up',
        ];
    }

    public function checkNowAction(): Action
    {
        return Action::make('checkNow')
            ->label('Check now')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->action(function (): void {
                $result = app(UpdateChecker::class)->check(force: true);
                unset($this->update);

                $notification = match ($result['status']) {
                    'update_available' => Notification::make()->title('Version '.($result['latest'] ?? '').' is available')->success(),
                    'up_to_date' => Notification::make()->title('You are on the latest version')->success(),
                    'not_configured' => Notification::make()->title('Release checks are not configured')->warning(),
                    default => Notification::make()->title('Could not check for updates')->body($result['error'] ?? null)->danger(),
                };

                $notification->send();
            });
    }

    public function runCommandAction(): Action
    {
        return Action::make('runCommand')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => $this->commands[$arguments['key'] ?? '']['label'] ?? 'Run command')
            ->modalDescription(fn (array $arguments): string => ($this->commands[$arguments['key'] ?? '']['description'] ?? '').(($this->commands[$arguments['key'] ?? '']['destructive'] ?? false) ? ' This changes the database and cannot be undone automatically.' : ''))
            ->modalIcon(fn (array $arguments): string => ($this->commands[$arguments['key'] ?? '']['destructive'] ?? false) ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-command-line')
            ->color(fn (array $arguments): string => ($this->commands[$arguments['key'] ?? '']['destructive'] ?? false) ? 'danger' : 'primary')
            ->modalSubmitActionLabel('Run')
            ->action(function (array $arguments): void {
                $key = (string) ($arguments['key'] ?? '');

                try {
                    $result = app(MaintenanceCommands::class)->run($key, CurrentUser::get());
                } catch (Throwable $e) {
                    Notification::make()->title('Command not run')->body($e->getMessage())->danger()->send();

                    return;
                }

                $this->lastRun = ['key' => $key, 'label' => $this->commands[$key]['label'], ...$result];

                Notification::make()
                    ->title($result['exit_code'] === 0 ? $this->commands[$key]['label'].' — done' : $this->commands[$key]['label'].' — failed')
                    ->{$result['exit_code'] === 0 ? 'success' : 'danger'}()
                    ->send();
            });
    }

    private function packageVersion(string $package): string
    {
        try {
            return (string) InstalledVersions::getPrettyVersion($package);
        } catch (Throwable) {
            return 'unknown';
        }
    }
}
