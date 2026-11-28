<x-layouts.auth :title="__('Forgot password')" :heading="__('Reset your password')" :subheading="__('Enter the email you signed up with. If an account exists, we will send a secure reset link.')">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" data-submit-once>
        @csrf
        <x-honeypot />
        <x-input name="email" type="email" :label="__('Email address')" required autofocus autocomplete="email" class="form-control py-2.5" />
        <x-submit-button>{{ __('Email me a reset link') }}</x-submit-button>
    </form>
    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">&larr; {{ __('Back to sign in') }}</a></p>
</x-layouts.auth>
