<?php

namespace App\Filament\Pages;

use App\Settings\SetupSettings;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Shown to staff who can't run the setup wizard while setup is still incomplete.
 */
class SetupPending extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $slug = 'setup-pending';

    protected static ?string $title = 'Setup in progress';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.setup-pending';

    public function mount(): void
    {
        if (app(SetupSettings::class)->isComplete()) {
            $this->redirect(Dashboard::getUrl());
        }
    }
}
