<?php

namespace App\Filament\Pages\Settings;

use Carbon\CarbonImmutable;
use Filament\Pages\SettingsPage;
use UnitEnum;

/**
 * Base for settings pages: each page is guarded by its own `settings.*` permission.
 */
abstract class AdminSettingsPage extends SettingsPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    /**
     * Settings properties typed as ?CarbonImmutable.
     *
     * @var list<string>
     */
    protected array $dateFields = [];

    /**
     * Permission required to open and save this page (see config/permissions.php).
     */
    protected static string $permission;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(static::$permission);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach ($this->dateFields as $field) {
            $data[$field] = ($data[$field] ?? null)?->format('Y-m-d H:i:s');
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach ($this->dateFields as $field) {
            $data[$field] = filled($data[$field] ?? null) ? CarbonImmutable::parse($data[$field]) : null;
        }

        return $data;
    }
}
