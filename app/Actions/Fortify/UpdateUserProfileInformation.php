<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\EmailVerification;
use App\Settings\RegionalSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    public function __construct(private EmailVerification $verification) {}

    /**
     * Validate and update the participant's profile. Changing the e-mail requires re-verification.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $isParticipant = $user->participant !== null;

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', Rule::unique('users')->ignore($user->id)],
            'phone' => app(RegionalSettings::class)->phoneRules(),
            'college' => [Rule::requiredIf($isParticipant), 'string', 'max:200'],
            'department' => [Rule::requiredIf($isParticipant), 'string', 'max:150'],
            'degree' => [Rule::requiredIf($isParticipant), Rule::in(app(ProfileOptions::class)->degrees())],
            'year_of_study' => [Rule::requiredIf($isParticipant), Rule::in(app(ProfileOptions::class)->years())],
            'college_roll_no' => ['nullable', 'string', 'max:50'],
        ], ['phone.regex' => app(RegionalSettings::class)->phoneFormat()->message()])->validateWithBag('updateProfileInformation');

        $email = mb_strtolower($data['email']);
        $emailChanged = $email !== $user->email;

        DB::transaction(function () use ($user, $data, $email, $emailChanged, $isParticipant): void {
            $user->forceFill([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'],
                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
            ])->save();

            if ($isParticipant) {
                $user->participant->update([
                    'college' => $data['college'],
                    'department' => $data['department'],
                    'degree' => $data['degree'],
                    'year_of_study' => $data['year_of_study'],
                    'college_roll_no' => $data['college_roll_no'] ?? null,
                ]);
            }
        });

        if ($emailChanged) {
            $this->verification->send($user);
        }
    }
}
