<?php

namespace App\Providers;

use App\Jobs\GeneratePosterJob;
use App\Models\Event as SymposiumEvent;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\RazorpayGateway;
use App\Services\Poster\PosterGenerator;
use App\Support\SubpathAwareVite;
use App\View\Composers\AuthLayoutComposer;
use App\View\Composers\SiteComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, RazorpayGateway::class);

        // Font CSS works when the site is served from a sub-folder.
        $this->app->singleton(Vite::class, SubpathAwareVite::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        // N+1 queries: fail the test suite, only log them while developing, ignore in production.
        Model::preventLazyLoading(! $this->app->isProduction());
        if (! $this->app->runningUnitTests()) {
            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
                Log::warning('N+1 query: lazy loaded ['.$relation.'] on ['.$model::class.']', ['url' => request()->path()]);
            });
        }

        if (str_starts_with(config()->string('app.url', ''), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(function (): Password {
            $rule = Password::min(8)->letters()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Super admins hold every permission. Only permission names (which contain a dot) are
        // granted here, so model policies (e.g. "can't delete an event with registrations") still apply.
        Gate::before(fn (User $user, string $ability): ?bool => str_contains($ability, '.') && $user->isSuperAdmin() ? true : null);
        Gate::policy(Role::class, RolePolicy::class);

        $this->configureRateLimiting();

        // Only the app's own views: Filament/Livewire layouts use a \$content variable of their own.
        View::composer(['components.*', 'partials.*', 'auth.*', 'home', 'home.*', 'events.*', 'gallery', 'team', 'contact', 'participant.*', 'departments.*', 'onspot.*', 'coming-soon', 'mail.*', 'pdf.*'], SiteComposer::class);
        View::composer('components.layouts.auth', AuthLayoutComposer::class);

        $this->refreshPosterOnContentChanges();
    }

    /**
     * Regenerate the poster when anything it shows changes (no-op without a browser).
     */
    private function refreshPosterOnContentChanges(): void
    {
        Event::listen(SettingsSaved::class, function (SettingsSaved $event): void {
            if (! PosterGenerator::$saving && in_array($event->settings::group(), ['branding', 'symposium', 'schedule', 'registration', 'content', 'contact', 'regional'], true)) {
                GeneratePosterJob::request();
            }
        });

        foreach (['saved', 'deleted'] as $modelEvent) {
            SymposiumEvent::{$modelEvent}(function (): void {
                GeneratePosterJob::request();
            });
        }
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinute(3)->by('contact-min|'.$request->ip()),
            Limit::perHour(10)->by('contact-hour|'.$request->ip()),
        ]);

        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(10)->by('register|'.$request->ip()));

        // Heavy renders (poster HTML with inlined fonts, pass PDF, certificate ZIPs) get their own counters.
        RateLimiter::for('health', fn (Request $request): Limit => Limit::perMinute(30)->by('health|'.$request->ip()));
        RateLimiter::for('poster', fn (Request $request): Limit => Limit::perMinute(20)->by('poster|'.$request->ip()));
        RateLimiter::for('pass', fn (Request $request): Limit => Limit::perMinute(10)->by('pass|'.self::requester($request)));
        RateLimiter::for('certificate-archive', fn (Request $request): Limit => Limit::perMinute(3)->by('certificate-archive|'.self::requester($request)));

        RateLimiter::for('otp-verify', fn (Request $request): Limit => Limit::perMinute(6)->by('otp|'.self::requester($request)));

        RateLimiter::for('otp-resend', fn (Request $request): array => [
            Limit::perMinute(1)->by('otp-resend-min|'.self::requester($request)),
            Limit::perHour(6)->by('otp-resend-hour|'.self::requester($request)),
        ]);

        RateLimiter::for('payments', fn (Request $request): Limit => Limit::perMinute(10)->by('payments|'.self::requester($request)));

        RateLimiter::for('webhooks', fn (Request $request): Limit => Limit::perMinute(120)->by('webhooks|'.$request->ip()));

        RateLimiter::for('participant-actions', fn (Request $request): Limit => Limit::perMinute(30)->by('actions|'.self::requester($request)));
    }

    /**
     * Rate-limit key part: the signed-in user's id, otherwise the client IP.
     */
    private static function requester(Request $request): string
    {
        $user = $request->user();

        return $user instanceof User ? (string) $user->id : ($request->ip() ?? '');
    }
}
