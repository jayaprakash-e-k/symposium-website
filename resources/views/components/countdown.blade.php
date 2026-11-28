@props(['to'])
<div data-countdown="{{ $to->toIso8601String() }}" class="grid grid-cols-4 gap-3 text-center" aria-label="{{ __('Time remaining') }}">
    @foreach (['days' => __('Days'), 'hours' => __('Hours'), 'minutes' => __('Minutes'), 'seconds' => __('Seconds')] as $unit => $label)
        <div class="rounded-xl bg-white/10 px-3 py-3 ring-1 ring-white/20 backdrop-blur">
            <span data-unit="{{ $unit }}" class="block text-3xl font-bold tabular-nums">--</span>
            <span class="text-xs tracking-wide text-white/70 uppercase">{{ $label }}</span>
        </div>
    @endforeach
</div>
