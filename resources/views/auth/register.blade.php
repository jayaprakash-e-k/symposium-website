@php
    use App\Actions\Fortify\ProfileOptions;
    $registration = app(\App\Settings\RegistrationSettings::class);
    $open = $registration->registration_enabled && $registration->mode() === \App\Enums\RegistrationMode::Online && app(\App\Settings\ScheduleSettings::class)->registrationWindowIsOpen();
@endphp
<x-layouts.auth :title="__('Create account')" :eyebrow="__('Register')" :heading="__('Claim your seat.')" :subheading="__('It takes a minute. We will email you a 6-digit code to verify your address.')" wide>
    @if (! $open)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">{{ __('Online registration is currently closed. You can still register at the venue on the day of the symposium.') }}</div>
    @else
        <form method="POST" action="{{ route('register') }}" class="space-y-8" data-submit-once>
            @csrf
            <section>
                <h2 class="eyebrow">{{ __('About you') }}</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><x-input name="name" :label="__('Full name')" required maxlength="120" autocomplete="name" /></div>
                    <x-input name="email" type="email" :label="__('Email address')" required maxlength="150" autocomplete="email" />
                    <x-input name="phone" type="tel" :label="__('Mobile number')" required inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" autocomplete="tel-national" :help="__('10-digit mobile number')" />
                </div>
            </section>
            <section>
                <h2 class="eyebrow">{{ __('Your college') }}</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><x-input name="college" :label="__('College name')" required maxlength="200" autocomplete="organization" /></div>
                    <x-input name="department" :label="__('Department')" required maxlength="150" />
                    <x-input name="college_roll_no" :label="__('Roll number (optional)')" maxlength="50" />
                    <x-select name="degree" :label="__('Degree')" required :placeholder="__('Select degree')" :options="array_combine(ProfileOptions::DEGREES, ProfileOptions::DEGREES)" />
                    <x-select name="year_of_study" :label="__('Year of study')" required :placeholder="__('Select year')" :options="array_combine(ProfileOptions::YEARS, ProfileOptions::YEARS)" />
                </div>
            </section>
            <section>
                <h2 class="eyebrow">{{ __('Security') }}</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <x-password-input :label="__('Password')" autocomplete="new-password" required :help="__('At least 8 characters, with letters and numbers.')" />
                    <x-password-input name="password_confirmation" :label="__('Confirm password')" autocomplete="new-password" required />
                </div>
            </section>
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <div>
                <label class="flex items-start gap-2 text-sm text-ink">
                    <input type="checkbox" name="terms" value="1" required class="mt-0.5 h-4 w-4 rounded border-rule" @checked(old('terms'))>
                    <span>{{ __('I agree to follow the event rules and the college code of conduct.') }}</span>
                </label>
                @error('terms')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-submit-button>{{ __('Create account') }}</x-submit-button>
        </form>
    @endif
    <p class="mt-8 text-center text-sm text-ink-soft">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">{{ __('Sign in') }}</a></p>
</x-layouts.auth>
