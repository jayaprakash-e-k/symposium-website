<x-layouts.auth :title="__('Verify your email')" :heading="__('Check your inbox')" :subheading="__('We sent a 6-digit code to :email. It expires in 10 minutes.', ['email' => auth()->user()->email])">
    <form method="POST" action="{{ route('verification.verify') }}" class="space-y-5" data-submit-once>
        @csrf
        <div>
            <label for="field-code" class="form-label">{{ __('Verification code') }}</label>
            <input id="field-code" name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus
                   class="form-control py-3 text-center font-mono text-3xl tracking-[0.6em]" placeholder="••••••" @error('code') aria-invalid="true" @enderror>
            @error('code')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <x-submit-button>{{ __('Verify email') }}</x-submit-button>
    </form>
    <div class="mt-8 flex items-center justify-between text-sm">
        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button type="submit" class="font-medium text-brand hover:underline">{{ __('Resend code') }}</button>
        </form>
        <a href="{{ route('profile.edit') }}" class="text-ink-soft hover:underline">{{ __('Wrong email?') }}</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-ink-soft hover:underline">{{ __('Sign out') }}</button>
        </form>
    </div>
</x-layouts.auth>
