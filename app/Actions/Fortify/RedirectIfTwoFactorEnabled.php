<?php

namespace App\Actions\Fortify;

use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login pipeline step: when the password is right and the account has two-factor authentication
 * on, nobody is signed in yet. The pending user id goes into the session and the browser is sent
 * to the code challenge; only a correct code (or recovery code) completes the sign-in.
 */
class RedirectIfTwoFactorEnabled extends RedirectIfTwoFactorAuthenticatable
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     */
    public function handle($request, $next): mixed
    {
        // Validates credentials (timeboxed, failed attempts count towards the login rate limit).
        $user = $this->validateCredentials($request);

        if ($user instanceof User && $user->hasTwoFactorEnabled()) {
            return $this->twoFactorChallengeResponse($request, $user);
        }

        return $next($request);
    }

    /**
     * @param  Request  $request
     * @param  User  $user
     */
    protected function twoFactorChallengeResponse($request, $user): Response
    {
        TwoFactorChallengeController::begin($request, $user, $request->boolean('remember'));

        TwoFactorAuthenticationChallenged::dispatch($user);

        return $request->wantsJson()
            ? response()->json(['two_factor' => true])
            : redirect()->route('two-factor.login');
    }
}
