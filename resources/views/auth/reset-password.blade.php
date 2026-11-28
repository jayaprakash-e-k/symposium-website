<x-layouts.auth :title="__('Set a new password')" :heading="__('Choose a new password')" :subheading="__('Use at least 8 characters with letters and numbers.')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" data-submit-once>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" type="email" :label="__('Email address')" :value="$request->query('email')" required autocomplete="username" readonly class="form-control bg-paper-2 py-2.5" />
        <x-password-input :label="__('New password')" autocomplete="new-password" required autofocus />
        <x-password-input name="password_confirmation" :label="__('Confirm new password')" autocomplete="new-password" required />
        <x-submit-button>{{ __('Save password and sign in') }}</x-submit-button>
    </form>
</x-layouts.auth>
