<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * A fixed whitelist of artisan commands staff may run from the System page.
 * Callers only ever pass a key; command names and arguments never come from input.
 */
class MaintenanceCommands
{
    public const RATE_LIMIT_PER_MINUTE = 10;

    /**
     * @return array<string, array{label: string, command: string, arguments: array<string, mixed>, description: string, destructive: bool, icon: string}>
     */
    public function all(): array
    {
        $commands = [
            'clear-caches' => ['label' => 'Clear all caches', 'command' => 'optimize:clear', 'arguments' => [], 'description' => 'Clears config, route, view, event and application caches. Safe; use after changing .env.', 'destructive' => false, 'icon' => 'heroicon-o-sparkles'],
            'optimize' => ['label' => 'Optimise', 'command' => 'optimize', 'arguments' => [], 'description' => 'Caches config, routes, views and events for faster production responses.', 'destructive' => false, 'icon' => 'heroicon-o-bolt'],
            'clear-views' => ['label' => 'Clear compiled views', 'command' => 'view:clear', 'arguments' => [], 'description' => 'Removes compiled Blade templates. Use if a page shows stale markup.', 'destructive' => false, 'icon' => 'heroicon-o-eye'],
            'migrate' => ['label' => 'Run database migrations', 'command' => 'migrate', 'arguments' => ['--force' => true], 'description' => 'Applies pending database changes after an update. Back up the database first.', 'destructive' => true, 'icon' => 'heroicon-o-circle-stack'],
            'sync-permissions' => ['label' => 'Sync roles & permissions', 'command' => 'permissions:sync', 'arguments' => [], 'description' => 'Adds new permissions and grants newly added defaults to the system roles. Keeps changes made in the Roles screen.', 'destructive' => false, 'icon' => 'heroicon-o-shield-check'],
            'storage-link' => ['label' => 'Create storage link', 'command' => 'storage:link', 'arguments' => [], 'description' => 'Links public/storage so uploaded logos and photos are visible on the site.', 'destructive' => false, 'icon' => 'heroicon-o-link'],
            'restart-queue' => ['label' => 'Restart queue workers', 'command' => 'queue:restart', 'arguments' => [], 'description' => 'Tells queue workers to reload the latest code after an update.', 'destructive' => false, 'icon' => 'heroicon-o-arrow-path'],
        ];

        if ($this->commandExists('settings:clear-cache')) {
            $commands['clear-settings-cache'] = ['label' => 'Clear settings cache', 'command' => 'settings:clear-cache', 'arguments' => [], 'description' => 'Reloads settings from the database if settings caching is enabled.', 'destructive' => false, 'icon' => 'heroicon-o-adjustments-horizontal'];
        }

        return $commands;
    }

    /**
     * @return array{exit_code: int, output: string}
     */
    public function run(string $key, User $user): array
    {
        $definition = $this->all()[$key] ?? throw new InvalidArgumentException('Unknown maintenance command.');

        if (! $user->can('system.maintenance')) {
            throw new RuntimeException('You are not allowed to run maintenance commands.');
        }

        $limiterKey = 'maintenance-commands|'.$user->getKey();

        if (RateLimiter::tooManyAttempts($limiterKey, self::RATE_LIMIT_PER_MINUTE)) {
            throw new RuntimeException('Too many commands. Try again in '.RateLimiter::availableIn($limiterKey).' seconds.');
        }

        RateLimiter::hit($limiterKey, 60);

        Log::info('Maintenance command run from the System page', ['user_id' => $user->getKey(), 'key' => $key, 'command' => $definition['command']]);

        try {
            $exitCode = Artisan::call($definition['command'], $definition['arguments']);
            $output = Artisan::output();
        } catch (Throwable $e) {
            report($e);
            $exitCode = 1;
            $output = 'The command failed: '.$e->getMessage();
        }

        return ['exit_code' => $exitCode, 'output' => trim(mb_substr($output, 0, 8000)) ?: 'Done.'];
    }

    private function commandExists(string $name): bool
    {
        return array_key_exists($name, Artisan::all());
    }
}
