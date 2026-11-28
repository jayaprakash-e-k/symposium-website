@php use App\Actions\Fortify\ProfileOptions; @endphp
<x-layouts.app :title="__('On-spot registration')" noindex>
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-8">
        <p class="eyebrow">{{ __('On-spot') }} / {{ $symposium->fullName() }}</p>
        <h1 class="mt-4 font-display text-5xl leading-[0.92] font-bold">{{ $event ? __('Join :event', ['event' => $event->name]) : __('Register at the venue') }}</h1>
        <p class="mt-4 text-ink-soft">{{ __('Fill this in on your phone. You will get a 6-digit code by email, then your participant ID. Fees are paid at the registration desk.') }}</p>

        @if (! $enabled)
            <div class="card mt-8">
                <p class="font-semibold">{{ __('On-spot self-registration is closed.') }}</p>
                <p class="mt-1 text-sm text-ink-soft">{{ __('Please visit the registration desk.') }}</p>
            </div>
        @else
            @if ($event)
                <div class="card mt-8 flex items-center justify-between gap-4 !p-5">
                    <div>
                        <p class="eyebrow">{{ __('You will be registered for') }}</p>
                        <p class="mt-1 text-lg font-semibold">{{ $event->name }}</p>
                        <p class="text-sm text-ink-soft">{{ $event->starts_at?->format('d M · g:i A') }} · {{ $event->venue }}</p>
                    </div>
                    @if ($event->is_team)
                        <p class="max-w-40 text-right text-xs text-ink-soft">{{ __('Team event: add teammates after signing up.') }}</p>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('onspot.store') }}" class="mt-8 space-y-6" data-submit-once>
                @csrf
                <input type="hidden" name="event" value="{{ $event?->slug }}">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><x-input name="name" :label="__('Full name')" required maxlength="120" autocomplete="name" /></div>
                    <x-input name="email" type="email" :label="__('Email')" required maxlength="150" autocomplete="email" inputmode="email" />
                    <x-input name="phone" type="tel" :label="__('Mobile number')" required inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" autocomplete="tel-national" />
                    <div class="sm:col-span-2"><x-input name="college" :label="__('College')" required maxlength="200" /></div>
                    <x-input name="department" :label="__('Department')" required maxlength="150" />
                    <x-input name="college_roll_no" :label="__('Roll number (optional)')" maxlength="50" />
                    <x-select name="degree" :label="__('Degree')" required :placeholder="__('Select')" :options="array_combine(ProfileOptions::DEGREES, ProfileOptions::DEGREES)" />
                    <x-select name="year_of_study" :label="__('Year')" required :placeholder="__('Select')" :options="array_combine(ProfileOptions::YEARS, ProfileOptions::YEARS)" />
                    <x-password-input :label="__('Password')" autocomplete="new-password" required />
                    <x-password-input name="password_confirmation" :label="__('Confirm password')" autocomplete="new-password" required />
                </div>
                <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <x-submit-button>{{ __('Register') }}</x-submit-button>
                <p class="text-center text-sm text-ink-soft">{{ __('Already registered?') }} <a href="{{ route('login') }}" class="link-underline text-ink">{{ __('Sign in') }}</a></p>
            </form>
        @endif
    </div>
</x-layouts.app>
