@props(['title', 'subtitle' => null, 'eyebrow' => null])
<div class="grain border-b border-rule">
    <div class="mx-auto max-w-7xl px-4 pt-14 pb-12 sm:px-8 md:pt-20">
        @if ($eyebrow)
            <p class="eyebrow" data-reveal>{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-4 font-display text-5xl leading-[0.92] font-bold sm:text-7xl" data-reveal style="--reveal-index:1">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-5 max-w-3xl text-lg text-ink-soft" data-reveal style="--reveal-index:2">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
