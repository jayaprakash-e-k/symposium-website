<?php

namespace App\Actions\Fortify;

use App\Actions\RegisterParticipant;
use App\Enums\RegistrationMode;
use App\Models\User;
use App\Services\EmailVerification;
use App\Settings\RegionalSettings;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private RegisterParticipant $registerParticipant,
        private RegistrationSettings $registration,
        private ScheduleSettings $schedule,
        private EmailVerification $verification,
    ) {}

    /**
     * Validate and create a newly registered participant.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $this->ensureRegistrationIsOpen();
        $this->ensureNotRateLimited();

        // Honeypot: real users never fill this hidden field.
        if (filled($input['website'] ?? null)) {
            throw ValidationException::withMessages(['email' => __('Unable to register. Please try again.')]);
        }

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', Rule::unique(User::class)],
            'phone' => app(RegionalSettings::class)->phoneRules(),
            'college' => ['required', 'string', 'max:200'],
            'department' => ['required', 'string', 'max:150'],
            'degree' => ['required', Rule::in(app(ProfileOptions::class)->degrees())],
            'year_of_study' => ['required', Rule::in(app(ProfileOptions::class)->years())],
            'college_roll_no' => ['nullable', 'string', 'max:50'],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'phone.regex' => app(RegionalSettings::class)->phoneFormat()->message(),
        ])->validate();

        $data['email'] = mb_strtolower($data['email']);

        $user = $this->registerParticipant->handle($data)->user;

        $this->verification->send($user);

        return $user;
    }

    private function ensureRegistrationIsOpen(): void
    {
        if (! $this->registration->registration_enabled
            || $this->registration->mode() === RegistrationMode::Onspot
            || ! $this->schedule->registrationWindowIsOpen()) {
            throw ValidationException::withMessages(['email' => __('Online registration is currently closed.')]);
        }
    }

    private function ensureNotRateLimited(): void
    {
        $key = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['email' => __('Too many registrations from this network. Please try again later.')]);
        }

        RateLimiter::hit($key, 3600);
    }
}
