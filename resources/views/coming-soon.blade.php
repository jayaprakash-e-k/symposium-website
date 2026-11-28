@php use App\Support\Branding; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Coming soon') }}</title>
    <style>:root { --brand-primary: {{ Branding::color($branding->primary_color ?? null, '#4f46e5') }}; --brand-accent: {{ Branding::color($branding->accent_color ?? null, '#f59e0b') }}; }</style>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="site grain flex min-h-full flex-col justify-between px-6 py-10 sm:px-12">
    <p class="eyebrow">{{ $branding->college_name }}</p>
    <div>
        <p class="eyebrow">{{ __('Coming soon') }}</p>
        <h1 class="mt-4 font-display text-[clamp(3.5rem,12vw,10rem)] leading-[0.85] font-bold tracking-tighter">{{ $symposium->name }}<span class="text-brand">.</span></h1>
        <p class="mt-6 max-w-xl text-lg text-ink-soft">{{ __('We are setting things up. Check back shortly for events, dates and registration.') }}</p>
    </div>
    <p class="font-mono text-xs text-ink-soft"><a href="{{ route('login') }}" class="link-underline">{{ __('Organiser sign in') }}</a></p>
</body>
</html>
