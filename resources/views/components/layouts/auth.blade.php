@props(['title', 'heading', 'subheading' => null, 'eyebrow' => null, 'wide' => false])
@php
    use App\Support\Branding;
    $logo = Branding::url($branding->symposium_logo);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <script>document.documentElement.classList.add('js')</script>
    <title>{{ $title }} · {{ $symposium->fullName() }}</title>
    @if ($favicon = Branding::url($branding->favicon))
        <link rel="icon" href="{{ $favicon }}">
    @endif
    <style>
        :root {
            --brand-primary: {{ Branding::color($branding->primary_color, '#4f46e5') }};
            --brand-secondary: {{ Branding::color($branding->secondary_color, '#0f172a') }};
            --brand-accent: {{ Branding::color($branding->accent_color, '#f59e0b') }};
        }
    </style>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site h-full antialiased">
    <div class="grid min-h-full lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
        {{-- Editorial brand panel (always dark) --}}
        <aside class="grain relative hidden flex-col overflow-hidden bg-zinc-950 text-zinc-100 lg:flex">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 grid grid-cols-6 px-12">
                @for ($i = 0; $i < 6; $i++)
                    <span class="border-s border-white/[0.06] last:border-e"></span>
                @endfor
            </div>
            <div aria-hidden="true" class="pointer-events-none absolute -top-40 -right-40 h-[28rem] w-[28rem] rounded-full bg-brand/40 blur-[110px]"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-48 -left-24 h-[26rem] w-[26rem] rounded-full bg-accent/20 blur-[120px]"></div>

            <div class="relative flex items-center justify-between px-12 pt-10">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="" class="h-9 w-auto">
                    @endif
                    <span class="font-display text-lg font-bold">{{ $symposium->name }}<span class="text-accent">.</span></span>
                </a>
                <span class="font-mono text-[11px] tracking-[0.18em] text-white/50 uppercase">{{ $branding->college_short_name ?: $branding->college_name }}</span>
            </div>

            <div class="relative flex flex-1 flex-col justify-center px-12">
                <p class="font-mono text-[11px] tracking-[0.18em] text-white/50 uppercase" data-reveal><span class="text-accent">→</span> &nbsp;{{ $symposium->tagline }}</p>
                <h2 class="mt-6 font-display text-[clamp(4rem,8.5vw,8.5rem)] leading-[0.82] font-bold tracking-tighter">
                    <span class="block" data-reveal style="--reveal-index:1">{{ $symposium->name }}</span>
                    <span class="block text-brand brightness-125" data-reveal style="--reveal-index:2">{{ $symposium->edition }}</span>
                </h2>

                @if ($symposium->starts_at)
                    <dl class="mt-10 flex flex-wrap gap-x-10 gap-y-3 font-mono text-xs text-white/70" data-reveal style="--reveal-index:3">
                        <div><dt class="text-white/40 uppercase">{{ __('Date') }}</dt><dd class="mt-1 text-white">{{ $symposium->starts_at->format('d.m.Y · H:i') }}</dd></div>
                        @if ($symposium->venue)
                            <div><dt class="text-white/40 uppercase">{{ __('Venue') }}</dt><dd class="mt-1 text-white">{{ $symposium->venue }}</dd></div>
                        @endif
                    </dl>
                    @if ($symposium->starts_at->isFuture())
                        <x-countdown-clock :to="$symposium->starts_at" class="mt-8 max-w-md" data-reveal style="--reveal-index:4" />
                    @endif
                @endif
            </div>

            @if (count($tickerEvents))
                <div class="relative overflow-hidden border-t border-white/10 py-4" aria-hidden="true">
                    <div class="animate-marquee flex w-max gap-8 font-display text-xl font-bold text-white/30">
                        @foreach ([1, 2] as $copy)
                            @foreach ($tickerEvents as $name)
                                <span class="flex items-center gap-8 whitespace-nowrap">{{ $name }} <span class="text-accent/70">✦</span></span>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>

        {{-- Form panel --}}
        <main class="relative flex flex-col px-6 py-8 sm:px-12 lg:px-16">
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="font-display text-lg font-bold lg:invisible">{{ $symposium->name }}<span class="text-brand">.</span></a>
                <a href="{{ route('home') }}" class="eyebrow link-underline !text-ink">&larr; {{ __('Back to site') }}</a>
            </div>

            @if ($symposium->starts_at?->isFuture())
                <div class="mt-6 rounded-3xl bg-zinc-950 p-4 text-zinc-100 lg:hidden">
                    <p class="mb-3 font-mono text-[10px] tracking-[0.18em] text-white/50 uppercase">{{ $symposium->fullName() }} · {{ __('starts in') }}</p>
                    <x-countdown-clock :to="$symposium->starts_at" size="sm" />
                </div>
            @endif

            <div @class(['mx-auto flex w-full flex-1 flex-col justify-center py-12', 'max-w-md' => ! $wide, 'max-w-2xl' => $wide])>
                <p class="eyebrow" data-reveal>{{ $eyebrow ?? $symposium->fullName() }}</p>
                <h1 class="mt-3 font-display text-5xl leading-[0.95] font-bold" data-reveal style="--reveal-index:1">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="mt-4 text-ink-soft" data-reveal style="--reveal-index:2">{{ $subheading }}</p>
                @endif

                @if (session('status') && ! in_array(session('status'), ['profile-information-updated', 'password-updated'], true))
                    <div class="mt-6 flex gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-sm" role="status">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <div class="mt-10" data-reveal style="--reveal-index:3">{{ $slot }}</div>
            </div>

            <p class="text-center font-mono text-[11px] text-ink-soft">&copy; {{ now()->year }} {{ $branding->college_name }}</p>
        </main>
    </div>
</body>
</html>
