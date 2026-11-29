@props(['title' => null, 'description' => null, 'image' => null, 'schema' => [], 'noindex' => false])
@php
    use App\Support\Branding;
    use App\Support\Seo;
    $seo = app(Seo::class);
    $pageTitle = $seo->title($title);
    $metaDescription = $seo->description($description);
    $ogImage = $seo->image($image);
    $canonical = url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>document.documentElement.classList.add('js')</script>
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    @if ($content->seo_keywords)
        <meta name="keywords" content="{{ $content->seo_keywords }}">
    @endif
    @if ($noindex || ! app()->isProduction())
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $symposium->fullName() }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="en_IN">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="theme-color" content="{{ Branding::color($branding->primary_color, '#4f46e5') }}">
    @if ($favicon = Branding::url($branding->favicon))
        <link rel="icon" href="{{ $favicon }}">
    @endif
    {{-- Installable participant app --}}
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="apple-touch-icon" href="{{ app(\App\Services\Pwa\PwaIcons::class)->url('apple-touch-180') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $symposium->name }}">
    <meta name="sw-url" content="{{ route('pwa.sw') }}">
    <style>
        :root {
            --brand-primary: {{ Branding::color($branding->primary_color, '#4f46e5') }};
            --brand-secondary: {{ Branding::color($branding->secondary_color, '#0f172a') }};
            --brand-accent: {{ Branding::color($branding->accent_color, '#f59e0b') }};
        }
    </style>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ Seo::jsonLd(array_merge([['@context' => 'https://schema.org', ...$seo->organization()]], $schema)) }}
    @stack('head')
</head>
<body class="site flex min-h-screen flex-col antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-paper">{{ __('Skip to content') }}</a>

    @if ($content->announcementIsActive())
        <aside class="bg-zinc-950 text-zinc-100" aria-label="{{ __('Announcement') }}">
            <p class="mx-auto flex max-w-7xl items-center justify-center gap-3 px-4 py-2 text-center text-xs sm:px-8">
                <span class="h-1.5 w-1.5 shrink-0 animate-pulse rounded-full bg-accent" aria-hidden="true"></span>
                @if ($content->announcement_url && str_starts_with($content->announcement_url, 'https://'))
                    <a href="{{ $content->announcement_url }}" class="link-underline" rel="noopener">{{ $content->announcement_text }} &rarr;</a>
                @else
                    <span>{{ $content->announcement_text }}</span>
                @endif
            </p>
        </aside>
    @endif

    @include('partials.header')

    <main id="main" class="flex-1">
        @include('partials.flash')
        {{ $slot }}
    </main>

    @include('partials.footer')

    @stack('scripts')
</body>
</html>
