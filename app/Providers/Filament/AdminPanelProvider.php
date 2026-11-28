<?php

namespace App\Providers\Filament;

use App\Filament\Http\Authenticate;
use App\Filament\Http\LogoutResponse;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\RedirectToLogin;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\EnsureSetupComplete;
use App\Http\Middleware\EnsureTwoFactorForRequiredRoles;
use App\Notifications\TwoFactorCodeNotification;
use App\Settings\BrandingSettings;
use App\Settings\SymposiumSettings;
use App\Support\Branding;
use App\Support\FormData;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Livewire;
use Throwable;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Sidebar group order (the dashboard, "Overview", is ungrouped and always first).
     *
     * @var list<string>
     */
    public const NAVIGATION_GROUPS = ['Symposium', 'People', 'Finance', 'Reports', 'Website', 'Communication', 'Users & access', 'Settings'];

    public function register(): void
    {
        parent::register();

        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        // Re-check the 2FA requirement on Livewire requests made from panel pages, not just page loads.
        Livewire::addPersistentMiddleware([EnsureTwoFactorForRequiredRoles::class]);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Single sign-in for every role lives at /login (Fortify); /admin/login just forwards there.
            ->login(RedirectToLogin::class)
            ->profile(EditProfile::class, isSimple: false)
            // Two-factor authentication (authenticator app + recovery codes, and/or e-mailed codes). The
            // sign-in challenge runs in the shared /login flow (TwoFactorChallengeController); this registers
            // the management UI on the profile page and the "set up required" screen. "Required" applies the
            // middleware below to every page, which enforces it only for the roles in Settings → Security.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
                EmailAuthentication::make()->codeNotification(TwoFactorCodeNotification::class)->codeExpiryMinutes(10),
            ], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(EnsureTwoFactorForRequiredRoles::class)
            ->brandName(fn (): string => $this->brandName())
            ->brandLogo(fn (): ?string => $this->assetUrl(fn (BrandingSettings $b): ?string => $b->symposium_logo ?? $b->college_logo))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): ?string => $this->assetUrl(fn (BrandingSettings $b): ?string => $b->favicon))
            ->colors(fn (): array => [
                'primary' => $this->accessiblePalette($this->primaryColor()),
                'gray' => Color::Zinc,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'success' => Color::Emerald,
                'info' => Color::Sky,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->darkMode()
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->maxContentWidth(Width::Full)
            ->unsavedChangesAlerts()
            ->breadcrumbs()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldKeyBindingSuffix()
            // Every group starts collapsed; the sidebar script expands only the active page's group.
            ->navigationGroups(collect(self::NAVIGATION_GROUPS)
                ->map(fn (string $label): NavigationGroup => NavigationGroup::make($label)->collapsible()->collapsed())
                ->all())
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn (): string => view('filament.hooks.sidebar-groups')->render())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->databaseTransactions()
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureSetupComplete::class,
            ]);
    }

    private function brandName(): string
    {
        try {
            return app(SymposiumSettings::class)->fullName();
        } catch (Throwable) {
            return FormData::textOf(config('app.name'));
        }
    }

    /**
     * Anchor the brand colour at shade 500 (Tailwind v3-style palette). Filament renders solid
     * buttons with white text only when shades 500/600 meet WCAG AA against white, so dark brand
     * colours get solid brand buttons, and light ones automatically use an accessible pale style.
     *
     * @return array<int, string>
     */
    private function accessiblePalette(string $hex): array
    {
        return Color::generateV3Palette($hex);
    }

    private function primaryColor(): string
    {
        try {
            $color = app(BrandingSettings::class)->primary_color;

            return preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1 ? $color : '#4f46e5';
        } catch (Throwable) {
            return '#4f46e5';
        }
    }

    private function assetUrl(callable $resolver): ?string
    {
        try {
            $path = app()->call($resolver);

            return is_string($path) && $path !== '' ? Branding::url($path) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
