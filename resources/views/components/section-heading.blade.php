@props(['number', 'eyebrow', 'title', 'lead' => null])
<div {{ $attributes->merge(['class' => 'grid gap-6 border-t border-rule pt-6 md:grid-cols-12']) }}>
    <p class="eyebrow md:col-span-3" data-reveal><span class="text-brand">{{ $number }}</span> &nbsp;/&nbsp; {{ $eyebrow }}</p>
    <div class="md:col-span-9">
        <h2 class="font-display text-4xl leading-[0.95] font-bold sm:text-6xl" data-reveal style="--reveal-index:1">{{ $title }}</h2>
        @if ($lead)
            <p class="mt-5 max-w-2xl text-lg text-ink-soft" data-reveal style="--reveal-index:2">{{ $lead }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
