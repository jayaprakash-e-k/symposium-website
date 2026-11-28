@php
    use App\Support\Branding;
    $heroImage = Branding::url($content->hero_image) ?? Branding::url($symposium->poster);
    $name = $content->hero_heading ?: $symposium->name;
    $letters = preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY);
@endphp
<section class="grain relative overflow-hidden" aria-labelledby="hero-title">
    {{-- Faint editorial grid --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 mx-auto grid max-w-7xl grid-cols-4 px-4 sm:px-8 md:grid-cols-12">
        @for ($i = 0; $i < 12; $i++)
            <span @class(['border-s border-rule/70', 'hidden md:block' => $i >= 4, 'last:border-e'])></span>
        @endfor
    </div>

    <div class="relative mx-auto max-w-7xl px-4 pt-10 pb-16 sm:px-8 md:pt-16 md:pb-24">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="eyebrow" data-reveal><span class="text-brand">{{ $number }}</span> &nbsp;/&nbsp; {{ $symposium->tagline }}</p>
            <p class="eyebrow" data-reveal>{{ $branding->college_short_name ?: $branding->college_name }}</p>
        </div>

        <h1 id="hero-title" class="mt-8 font-display text-[clamp(4.5rem,17vw,15.5rem)] leading-[0.82] font-bold tracking-tighter">
            <span class="sr-only">{{ $symposium->fullName() }}</span>
            <span data-split aria-hidden="true" class="block overflow-hidden pb-[0.06em]">
                @foreach ($letters as $i => $letter)<span style="--i: {{ $i }}">{!! $letter === ' ' ? '&nbsp;' : e($letter) !!}</span>@endforeach
            </span>
            <span aria-hidden="true" class="mt-1 flex items-end gap-6">
                <span class="text-outline text-brand" data-reveal style="--reveal-index:3">{{ $symposium->edition }}</span>
                <span class="hidden h-[0.08em] flex-1 translate-y-[-0.3em] bg-ink md:block" data-reveal style="--reveal-index:4"></span>
            </span>
        </h1>

        <div class="mt-12 grid gap-10 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5" data-reveal style="--reveal-index:4">
                <p class="text-xl leading-snug text-ink-soft sm:text-2xl">{{ $content->hero_subheading ?: ($symposium->description ? \Illuminate\Support\Str::limit($symposium->description, 160) : $symposium->tagline) }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($registrationOpen)
                        <a href="{{ route('register') }}" class="btn-ink">{{ __('Register now') }} <span aria-hidden="true">&rarr;</span></a>
                    @endif
                    <a href="#events" class="btn-line">{{ __('Explore :n events', ['n' => $events->count()]) }}</a>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-x-6 gap-y-6 border-t border-rule pt-6 md:col-span-4 md:col-start-7" data-reveal style="--reveal-index:5">
                @if ($symposium->starts_at)
                    <div>
                        <dt class="eyebrow">{{ __('Date') }}</dt>
                        <dd class="mt-1 font-display text-2xl font-bold">{{ $symposium->starts_at->format('d.m.Y') }}</dd>
                        <dd class="text-sm text-ink-soft">{{ $symposium->starts_at->format('l, g:i A') }}</dd>
                    </div>
                @endif
                @if ($symposium->venue)
                    <div>
                        <dt class="eyebrow">{{ __('Venue') }}</dt>
                        <dd class="mt-1 text-sm leading-snug">{{ $symposium->venue }}</dd>
                    </div>
                @endif
                @if ($content->show_countdown && $symposium->starts_at?->isFuture())
                    <div class="col-span-2">
                        <dt class="eyebrow">{{ __('Starts in') }}</dt>
                        <dd data-countdown="{{ $symposium->starts_at->toIso8601String() }}" class="mt-2 flex gap-4 font-mono text-3xl tabular-nums">
                            @foreach (['days' => 'd', 'hours' => 'h', 'minutes' => 'm', 'seconds' => 's'] as $unit => $suffix)
                                <span><span data-unit="{{ $unit }}">--</span><span class="text-base text-ink-soft">{{ $suffix }}</span></span>
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>

            {{-- Rotating badge --}}
            <a href="{{ $registrationOpen ? route('register') : '#events' }}" class="group relative mx-auto hidden h-36 w-36 md:col-span-2 md:col-start-11 md:block" aria-label="{{ $registrationOpen ? __('Register now') : __('See events') }}" data-reveal style="--reveal-index:6">
                <svg viewBox="0 0 120 120" class="animate-spin-slow h-full w-full" aria-hidden="true">
                    <defs><path id="badge-circle" d="M60,60 m-48,0 a48,48 0 1,1 96,0 a48,48 0 1,1 -96,0"/></defs>
                    <text class="fill-ink font-mono text-[9.5px] tracking-[0.3em] uppercase"><textPath href="#badge-circle">{{ $registrationOpen ? __('Register now') : __('See you there') }} · {{ $symposium->name }} · {{ $symposium->edition }} ·</textPath></text>
                </svg>
                <span class="absolute inset-0 m-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand text-2xl text-white transition group-hover:scale-110 group-hover:rotate-45" aria-hidden="true">&nearr;</span>
            </a>
        </div>

        @if ($heroImage)
            <figure class="mt-16 overflow-hidden rounded-[2rem] border border-rule" data-reveal>
                <img src="{{ $heroImage }}" alt="{{ __(':name poster', ['name' => $symposium->fullName()]) }}" class="max-h-[34rem] w-full object-cover transition duration-[1.6s] hover:scale-[1.03]" fetchpriority="high">
            </figure>
        @endif
    </div>
</section>
