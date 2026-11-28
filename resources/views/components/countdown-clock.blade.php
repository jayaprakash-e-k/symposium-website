@props(['to', 'size' => 'lg'])
@php
    $units = ['days' => __('Days'), 'hours' => __('Hours'), 'minutes' => __('Min'), 'seconds' => __('Sec')];
@endphp
<div data-countdown="{{ $to->toIso8601String() }}" {{ $attributes->merge(['class' => 'flex items-stretch gap-2 sm:gap-3']) }} role="timer" aria-label="{{ __('Time until :date', ['date' => $to->format('j F Y')]) }}">
    @foreach ($units as $unit => $label)
        @if (! $loop->first)
            <span class="self-center pb-5 font-display text-2xl font-bold text-accent/70" aria-hidden="true">:</span>
        @endif
        <div @class([
            'relative flex flex-1 flex-col items-center overflow-hidden rounded-2xl border border-white/10 bg-white/[0.04] backdrop-blur',
            'min-w-16 px-2 pt-3 pb-2.5 sm:min-w-20' => $size === 'lg',
            'min-w-12 px-1.5 pt-2 pb-2' => $size === 'sm',
        ])>
            <span aria-hidden="true" class="absolute inset-x-0 top-1/2 h-px bg-white/10"></span>
            <span data-unit="{{ $unit }}" @class([
                'countdown-digit relative font-display leading-none font-bold tabular-nums',
                'text-4xl sm:text-5xl' => $size === 'lg',
                'text-2xl' => $size === 'sm',
            ])>--</span>
            <span class="mt-2 font-mono text-[10px] tracking-[0.2em] text-white/55 uppercase">{{ $label }}</span>
            <span aria-hidden="true" class="absolute inset-x-0 bottom-0 h-0.5 bg-white/5">
                <span data-progress="{{ $unit }}" class="block h-full w-0 bg-accent transition-[width] duration-700 ease-out"></span>
            </span>
        </div>
    @endforeach
</div>
