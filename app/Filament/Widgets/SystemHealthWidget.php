<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\System;
use App\Services\Health\HealthCheck;
use App\Services\Health\HealthChecker;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Route;

/**
 * Dashboard summary of the health checks: overall status and anything that needs attention.
 */
class SystemHealthWidget extends Widget
{
    protected string $view = 'filament.widgets.system-health';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('system.health');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $checks = app(HealthChecker::class)->run();

        return [
            'status' => HealthChecker::overall($checks),
            'checks' => array_map(fn (HealthCheck $check): array => $check->toArray(), $checks),
            'systemUrl' => System::canAccess() ? System::getUrl().'#health' : null,
            'backupsUrl' => Route::has('filament.admin.pages.backups') ? route('filament.admin.pages.backups') : null,
        ];
    }
}
