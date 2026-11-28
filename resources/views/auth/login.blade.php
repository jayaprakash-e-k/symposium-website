@php
    $registration = app(\App\Settings\RegistrationSettings::class);
    $registrationOpen = $registration->registration_enabled
        && $registration->mode() === \App\Enums\RegistrationMode::Online
        && app(\App\Settings\ScheduleSettings::class)->registrationWindowIsOpen();
@endphp
<x-layouts.auth :title="__('Sign in')" :eyebrow="__('Sign in')" :heading="__('Welcome back.')" :subheading="__('Participants, coordinators and organisers all sign in here.')">
    @if ($errors->any())
        <div class="mb-6 flex gap-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200" role="alert">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" data-submit-once>
        @csrf
        <x-honeypot />
        <div>
            <label for="field-email" class="form-label">{{ __('Email address') }}</label>
            <input id="field-email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email" class="form-control py-2.5" placeholder="you@college.edu">
        </div>

        <x-password-input :label="__('Password')" required class="py-2.5">
            <x-slot:corner>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand hover:underline">{{ __('Forgot password?') }}</a>
            </x-slot:corner>
        </x-password-input>

        <label class="flex items-center gap-2 text-sm text-ink">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-rule text-brand focus:ring-brand/40" @checked(old('remember'))>
            {{ __('Keep me signed in on this device') }}
        </label>

        <x-submit-button>{{ __('Sign in') }}</x-submit-button>
    </form>

    <div class="my-8 flex items-center gap-4 text-xs eyebrow">
        <span class="h-px flex-1 bg-rule"></span>{{ __('New here?') }}<span class="h-px flex-1 bg-rule"></span>
    </div>

    @if ($registrationOpen)
        <a href="{{ route('register') }}" class="btn-line w-full justify-center">{{ __('Create a participant account') }}</a>
    @else
        <p class="text-center text-sm text-ink-soft">{{ __('Online registration is closed. You can still register at the venue.') }}</p>
    @endif
    <p class="mt-6 text-center text-xs text-ink-soft">{{ __('Coordinator accounts are created by the organisers. Check your inbox for an invitation.') }}</p>
</x-layouts.auth>
