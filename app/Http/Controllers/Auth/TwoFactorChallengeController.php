<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Symfony\Component\HttpFoundation\Response;

/**
 * Second sign-in step for accounts with two-factor authentication (staff). The password step
 * (RedirectIfTwoFactorEnabled) leaves only a short-lived pending user id in the session; the
 * user is logged in here, after a valid authenticator code or an unused recovery code.
 */
class TwoFactorChallengeController extends Controller
{
    private const SESSION_KEY = 'two_factor.pending';

    /** Minutes the pending challenge stays valid after the password step. */
    private const TTL_MINUTES = 5;

    /** Wrong codes allowed per account per minute. */
    private const MAX_ATTEMPTS = 5;

    public static function begin(Request $request, User $user, bool $remember): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'id' => $user->getKey(),
            'remember' => $remember,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): Response
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => __('Your sign-in expired. Please enter your password again.')]);
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:16'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ]);

        $code = preg_replace('/\s+/', '', (string) ($data['code'] ?? ''));
        $recoveryCode = trim((string) ($data['recovery_code'] ?? ''));
        $field = $recoveryCode !== '' ? 'recovery_code' : 'code';

        if ($code === '' && $recoveryCode === '') {
            throw ValidationException::withMessages(['code' => __('Enter the 6-digit code from your authenticator app.')]);
        }

        $throttleKey = 'two-factor-challenge|'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([$field => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($throttleKey)])]);
        }

        $provider = $this->provider();
        $valid = $recoveryCode !== ''
            ? $provider->verifyRecoveryCode($recoveryCode, $user)
            : (preg_match('/^\d{6}$/', $code) === 1 && $provider->verifyCode($code, $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true));

        if (! $valid) {
            RateLimiter::hit($throttleKey, 60);
            event(new TwoFactorAuthenticationFailed($user));

            throw ValidationException::withMessages([$field => $recoveryCode !== '' ? __('That recovery code is not valid or was already used.') : __('That code is not valid. Check your authenticator app and try again.')]);
        }

        RateLimiter::clear($throttleKey);

        $pending = $request->session()->pull(self::SESSION_KEY);

        Auth::guard((string) config('fortify.guard', 'web'))->login($user, (bool) ($pending['remember'] ?? false));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return app(LoginResponse::class)->toResponse($request);
    }

    /**
     * The user who passed the password step, if the challenge has not expired and the account
     * is still active with two-factor authentication on.
     */
    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::query()->find($pending['id'] ?? null);

        if ($user === null || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $user;
    }

    private function provider(): AppAuthentication
    {
        foreach (Filament::getPanel('admin')->getMultiFactorAuthenticationProviders() as $provider) {
            if ($provider instanceof AppAuthentication) {
                return $provider;
            }
        }

        return AppAuthentication::make()->recoverable();
    }
}
