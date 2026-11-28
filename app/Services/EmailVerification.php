<?php

namespace App\Services;

use App\Mail\EmailVerificationCodeMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * E-mail verification with a 6-digit one-time code.
 */
class EmailVerification
{
    public function __construct(private OneTimeCodeService $codes) {}

    public function send(User $user): void
    {
        $code = $this->codes->issue($user, OneTimeCodeService::PURPOSE_EMAIL_VERIFICATION);

        Mail::to($user)->send(new EmailVerificationCodeMail($user, $code));
    }

    /**
     * @return 'valid'|'invalid'|'expired'|'locked'
     */
    public function verify(User $user, string $code): string
    {
        $result = $this->codes->verify($user, OneTimeCodeService::PURPOSE_EMAIL_VERIFICATION, $code);

        if ($result === 'valid') {
            $firstVerification = $user->participant !== null && $user->participant->created_at->gt(now()->subDays(30)) && ! $user->hasVerifiedEmail();

            $user->forceFill(['email_verified_at' => now()])->save();

            if ($firstVerification && $user->participant->memberships()->doesntExist()) {
                Mail::to($user)->send(new WelcomeMail($user->participant));
            }
        }

        return $result;
    }
}
