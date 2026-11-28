<?php

namespace App\Http\Requests;

use App\Actions\Fortify\ProfileOptions;
use App\Models\User;
use App\Settings\RegionalSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class OnspotRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', Rule::unique(User::class)],
            'phone' => app(RegionalSettings::class)->phoneRules(),
            'college' => ['required', 'string', 'max:200'],
            'department' => ['required', 'string', 'max:150'],
            'degree' => ['required', Rule::in(app(ProfileOptions::class)->degrees())],
            'year_of_study' => ['required', Rule::in(app(ProfileOptions::class)->years())],
            'college_roll_no' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'event' => ['nullable', 'string', 'max:255'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => app(RegionalSettings::class)->phoneFormat()->message(),
            'website.prohibited' => __('Unable to register. Please try again.'),
        ];
    }
}
