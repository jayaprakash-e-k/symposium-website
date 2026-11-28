<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use App\Services\OneTimeCodeService;
use App\Support\AuditLogger;
use App\Support\FormData;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Symfony\Component\HttpFoundation\Response;

/**
 * Second sign-in step for accounts with two-factor authentication (staff). The password step
 * (RedirectIfTwoFactorEnabled) leaves only a short-lived pending user id in the session; the
 * user is logged in here, after a valid authenticator code, an unused recovery code or a code
 * e-mailed to them (when they turned e-mail codes on).
 */
class TwoFactorChallengeController extends Controller
{
    private const SESSION_KEY = 'two_factor.pending';

    /** Minutes the pending challenge stays valid after the password step. */
    private const TTL_MINUTES = 5;

    /** Wrong codes allowed per account per minute. */
    private const MAX_ATTEMPTS = 5;

    /** Seconds before another e-mail code can be requested. */
    private const EMAIL_RESEND_SECONDS = 60;

    public const EMAIL_CODE_PURPOSE = 'two_factor_login';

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
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        // E-mail is the only method: send the first code straight away.
        if (! $user->hasAppTwoFactor() && ! $request->session()->has(self::SESSION_KEY.'.email_sent')) {
            $this->sendEmailCode($request, $user);
        }

        return view('auth.two-factor-challenge', [
            'hasApp' => $user->hasAppTwoFactor(),
            'hasEmail' => $user->hasEmailAuthentication(),
            'emailSent' => $request->session()->has(self::SESSION_KEY.'.email_sent'),
            'maskedEmail' => $this->mask($user->email),
            'method' => match (true) {
                ! $user->hasAppTwoFactor() => 'email',
                ! $user->hasEmailAuthentication() => 'app',
                $request->query('method') === 'app' => 'app',
                $request->session()->has(self::SESSION_KEY.'.email_sent') => 'email',
                default => 'app',
            },
        ]);
    }

    /**
     * E-mail a sign-in code (for accounts with e-mail codes turned on).
     */
    public function sendEmail(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => __('Your sign-in expired. Please enter your password again.')]);
        }

        if (! $user->hasEmailAuthentication()) {
            return redirect()->route('two-factor.login');
        }

        $throttleKey = 'two-factor-email|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            return redirect()->route('two-factor.login')->withErrors(['email_code' => __('A code was just sent. You can ask for another in :seconds seconds.', ['seconds' => RateLimiter::availableIn($throttleKey)])]);
        }

        $this->sendEmailCode($request, $user);

        return redirect()->route('two-factor.login')->with('status', __('We e-mailed a 6-digit code to :email.', ['email' => $this->mask($user->email)]));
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
            'email_code' => ['nullable', 'string', 'max:16'],
        ]);

        $code = preg_replace('/\s+/', '', (string) ($data['code'] ?? '')) ?? '';
        $recoveryCode = trim((string) ($data['recovery_code'] ?? ''));
        $emailCode = preg_replace('/\s+/', '', (string) ($data['email_code'] ?? '')) ?? '';
        $field = match (true) {
            $recoveryCode !== '' => 'recovery_code',
            $emailCode !== '' => 'email_code',
            default => 'code',
        };

        if ($code === '' && $recoveryCode === '' && $emailCode === '') {
            throw ValidationException::withMessages($user->hasAppTwoFactor()
                ? ['code' => __('Enter the 6-digit code from your authenticator app.')]
                : ['email_code' => __('Enter the 6-digit code we e-mailed you.')]);
        }

        if ($field !== 'email_code' && ! $user->hasAppTwoFactor()) {
            throw ValidationException::withMessages(['email_code' => __('Enter the 6-digit code we e-mailed you.')]);
        }

        if ($field === 'email_code' && ! $user->hasEmailAuthentication()) {
            throw ValidationException::withMessages(['code' => __('Enter the 6-digit code from your authenticator app.')]);
        }

        $throttleKey = 'two-factor-challenge|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([$field => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($throttleKey)])]);
        }

        $emailStatus = null;

        if ($field === 'email_code') {
            $emailStatus = preg_match('/^\d{6}$/', $emailCode) === 1
                ? app(OneTimeCodeService::class)->verify($user, self::EMAIL_CODE_PURPOSE, $emailCode)
                : 'invalid';
            $valid = $emailStatus === 'valid';
        } else {
            $provider = $this->provider();
            $valid = $recoveryCode !== ''
                ? $provider->verifyRecoveryCode($recoveryCode, $user)
                : (preg_match('/^\d{6}$/', $code) === 1 && $provider->verifyCode($code, $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true));
        }

        if (! $valid) {
            RateLimiter::hit($throttleKey, 60);
            event(new TwoFactorAuthenticationFailed($user));

            throw ValidationException::withMessages([$field => match (true) {
                $field === 'recovery_code' => __('That recovery code is not valid or was already used.'),
                $emailStatus === 'expired' => __('That code has expired. Ask for a new one.'),
                $emailStatus === 'locked' => __('Too many wrong codes. Ask for a new one.'),
                $field === 'email_code' => __('That code is not valid. Check the latest e-mail and try again.'),
                default => __('That code is not valid. Check your authenticator app and try again.'),
            }]);
        }

        RateLimiter::clear($throttleKey);

        if ($field === 'recovery_code') {
            AuditLogger::log(AuditLogger::LOG_SECURITY, 'recovery_code_used', 'Signed in with a recovery code', $user, [], $user);
        }

        $pending = FormData::from($request->session()->pull(self::SESSION_KEY));

        Auth::guard(FormData::textOf(config('fortify.guard'), 'web'))->login($user, $pending->bool('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return app(LoginResponse::class)->toResponse($request);
    }

    private function sendEmailCode(Request $request, User $user): void
    {
        RateLimiter::hit('two-factor-email|'.$user->id, self::EMAIL_RESEND_SECONDS);

        $code = app(OneTimeCodeService::class)->issue($user, self::EMAIL_CODE_PURPOSE);
        Mail::to($user->email, $user->name)->send(new TwoFactorCodeMail($user, $code));

        $request->session()->put(self::SESSION_KEY.'.email_sent', now()->getTimestamp());
    }

    /**
     * a•••@college.edu — enough to recognise the address without revealing it.
     */
    private function mask(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).str_repeat('•', max(2, min(6, mb_strlen($local) - 1))).'@'.$domain;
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

        $user = User::query()->whereKey($pending['id'] ?? null)->first();

        if ($user === null || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $user;
    }

    private function provider(): AppAuthentication
    {
        foreach (Filament::getPanel('admin')?->getMultiFactorAuthenticationProviders() ?? [] as $provider) {
            if ($provider instanceof AppAuthentication) {
                return $provider;
            }
        }

        return AppAuthentication::make()->recoverable();
    }
}
