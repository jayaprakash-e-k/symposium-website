@php
    use App\Support\Branding;
    $heroImage = Branding::url($content->hero_image);
    $posterPath = $symposium->posterPath();
    $poster = Branding::url($posterPath);
    $posterPng = $symposium->poster ? null : Branding::url(\App\Services\Poster\PosterGenerator::pngPath($posterPath));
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
                <span class="text-transparent [-webkit-text-stroke:2px_var(--color-brand)]" data-reveal style="--reveal-index:3">{{ $symposium->edition }}</span>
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

        @if ($poster || $heroImage)
            <div @class(['mt-16 grid gap-4 md:gap-6', 'md:grid-cols-12' => $poster && $heroImage])>
                @if ($poster)
                    <figure @class(['group relative overflow-hidden rounded-[2rem] border border-rule bg-paper-2', 'md:col-span-5' => $heroImage, 'mx-auto w-full max-w-xl' => ! $heroImage]) data-reveal>
                        <button type="button" data-lightbox="poster-viewer" class="block w-full cursor-zoom-in focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand" aria-label="{{ __('Open the :name poster full screen', ['name' => $symposium->fullName()]) }}">
                            <img src="{{ \App\Support\ResponsiveImage::url($posterPath, 1080) }}" srcset="{{ \App\Support\ResponsiveImage::srcset($posterPath, [540, 1080]) }}" sizes="{{ $heroImage ? '(min-width: 768px) 40vw, 100vw' : '(min-width: 640px) 36rem, 100vw' }}" alt="{{ __(':name poster', ['name' => $symposium->fullName()]) }}" width="1080" height="1350" class="aspect-[4/5] w-full object-cover transition duration-[1.6s] group-hover:scale-[1.03]" fetchpriority="high">
                            <span class="absolute top-4 right-4 inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 font-mono text-[11px] tracking-[0.2em] text-paper uppercase opacity-90 transition group-hover:opacity-100">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5" aria-hidden="true"><path d="M3 3h5v2H6.41l3.3 3.29-1.42 1.42L5 6.41V8H3V3Zm9 0h5v5h-2V6.41l-3.29 3.3-1.42-1.42L13.59 5H12V3ZM8.29 10.29l1.42 1.42L6.41 15H8v2H3v-5h2v1.59l3.29-3.3Zm3.42 0L15 13.59V12h2v5h-5v-2h1.59l-3.3-3.29 1.42-1.42Z"/></svg>
                                {{ __('View poster') }}
                            </span>
                        </button>
                    </figure>
                @endif
                @if ($heroImage)
                    <figure @class(['overflow-hidden rounded-[2rem] border border-rule', 'md:col-span-7' => $poster]) data-reveal>
                        <img src="{{ \App\Support\ResponsiveImage::url($content->hero_image, 1200) }}" srcset="{{ \App\Support\ResponsiveImage::srcset($content->hero_image, [640, 1200, 1800]) }}" sizes="{{ $poster ? '(min-width: 768px) 58vw, 100vw' : '100vw' }}" alt="" @class(['w-full object-cover transition duration-[1.6s] hover:scale-[1.03]', 'h-full max-h-[34rem] md:max-h-none' => $poster, 'max-h-[34rem]' => ! $poster]) @if (! $poster) fetchpriority="high" @endif>
                    </figure>
                @endif
            </div>

            @if ($poster)
                <dialog id="poster-viewer" class="fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none bg-transparent p-0 backdrop:bg-black/90 backdrop:backdrop-blur-sm" aria-label="{{ __(':name poster', ['name' => $symposium->fullName()]) }}">
                    <div class="flex h-full w-full flex-col items-center justify-center gap-4 p-4 sm:p-8">
                        <img src="{{ $poster }}" alt="{{ __(':name poster', ['name' => $symposium->fullName()]) }}" class="max-h-[calc(100dvh-6rem)] w-auto max-w-full rounded-xl shadow-2xl" loading="lazy">
                        <div class="flex flex-wrap items-center justify-center gap-3">
                            <a href="{{ $posterPng ?? $poster }}" download class="btn-line border-white/30 text-white hover:bg-white hover:text-black">{{ __('Download') }}</a>
                            <button type="button" data-lightbox-close class="btn-line border-white/30 text-white hover:bg-white hover:text-black" autofocus>{{ __('Close') }} <span aria-hidden="true" class="font-mono text-xs opacity-60">Esc</span></button>
                        </div>
                    </div>
                </dialog>
            @endif
        @endif
    </div>
</section>
