<x-layouts.auth :title="__('Two-factor authentication')" :eyebrow="__('Sign in')" :heading="__('Confirm it’s you.')" :subheading="__('Open your authenticator app and enter the 6-digit code for this account.')">
    @if ($errors->any())
        <div class="mb-6 flex gap-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200" role="alert">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-5" data-submit-once>
        @csrf
        <div>
            <label for="field-code" class="form-label">{{ __('Authentication code') }}</label>
            <input id="field-code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" autofocus
                   class="form-control py-2.5 text-center font-mono text-2xl tracking-[0.5em]" placeholder="000000" aria-describedby="field-code-help">
            <p id="field-code-help" class="mt-1 text-xs text-ink-soft">{{ __('The code changes every 30 seconds.') }}</p>
        </div>

        <details class="group rounded-lg border border-rule p-4" @if ($errors->has('recovery_code')) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-brand">{{ __('Lost your phone? Use a recovery code') }}</summary>
            <div class="mt-4">
                <label for="field-recovery-code" class="form-label">{{ __('Recovery code') }}</label>
                <input id="field-recovery-code" name="recovery_code" type="text" autocomplete="off" spellcheck="false" class="form-control py-2.5 font-mono" placeholder="xxxxxxxxxx-xxxxxxxxxx">
                <p class="mt-1 text-xs text-ink-soft">{{ __('Each recovery code works once. Set up a new authenticator afterwards from your profile.') }}</p>
            </div>
        </details>

        <x-submit-button>{{ __('Verify and sign in') }}</x-submit-button>
    </form>

    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">&larr; {{ __('Back to sign in') }}</a></p>
</x-layouts.auth>
