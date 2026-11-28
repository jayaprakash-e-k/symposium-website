@php
    $palette = ['var(--primary-500)', 'var(--color-amber-500, #f59e0b)', 'var(--color-sky-500, #0ea5e9)', 'var(--color-emerald-500, #10b981)', 'var(--color-rose-500, #f43f5e)'];
    $labels = $chart['labels'];
    $series = $chart['series'];
    $format = fn ($v) => $chart['money'] ? \App\Support\Money::format((int) round($v * 100)) : number_format($v, $v == (int) $v ? 0 : 1);
    $max = max(1, collect($series)->flatMap(fn ($s) => $s['values'])->max() ?? 0);
@endphp

@if (count($labels) === 0 || collect($series)->flatMap(fn ($s) => $s['values'])->sum() == 0)
    <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Nothing to chart for the selected filters.') }}</p>
@elseif ($chart['type'] === 'line')
    @php
        $w = 640; $h = 200; $padX = 8; $padTop = 10;
        $n = max(1, count($labels) - 1);
        $x = fn ($i) => $padX + ($w - 2 * $padX) * ($i / $n);
        $y = fn ($v) => $padTop + ($h - $padTop) * (1 - $v / $max);
        $step = max(1, (int) ceil(count($labels) / 7));
    @endphp
    <figure>
        <svg viewBox="0 0 {{ $w }} {{ $h + 24 }}" class="h-56 w-full overflow-visible" role="img" aria-label="{{ $chart['title'] }}">
            @foreach ([0, 0.5, 1] as $g)
                <line x1="0" x2="{{ $w }}" y1="{{ $y($max * $g) }}" y2="{{ $y($max * $g) }}" class="stroke-gray-200 dark:stroke-white/10" stroke-dasharray="3 4" />
                <text x="{{ $w }}" y="{{ $y($max * $g) - 4 }}" text-anchor="end" class="fill-gray-400 text-[10px]">{{ $format($max * $g) }}</text>
            @endforeach
            @foreach ($series as $si => $s)
                @php $points = collect($s['values'])->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->implode(' '); @endphp
                @if ($si === 0)
                    <polygon points="{{ round($x(0), 1) }},{{ $h }} {{ $points }} {{ round($x(count($s['values']) - 1), 1) }},{{ $h }}" style="fill: {{ $palette[0] }}" opacity="0.08" />
                @endif
                <polyline points="{{ $points }}" fill="none" style="stroke: {{ $palette[$si % 5] }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
            @endforeach
            @foreach ($labels as $i => $label)
                @if ($i % $step === 0 || $i === count($labels) - 1)
                    <text x="{{ $x($i) }}" y="{{ $h + 18 }}" text-anchor="{{ $i === 0 ? 'start' : ($i === count($labels) - 1 ? 'end' : 'middle') }}" class="fill-gray-400 text-[10px]">{{ $label }}</text>
                @endif
            @endforeach
        </svg>
        @include('filament.reports.partials.legend', ['series' => $series, 'palette' => $palette])
    </figure>
@else
    @php $shown = array_slice($labels, 0, 20, true); @endphp
    <figure>
        <ul class="space-y-3">
            @foreach ($shown as $i => $label)
                <li class="grid grid-cols-[minmax(0,10rem)_1fr] items-center gap-3 sm:grid-cols-[minmax(0,14rem)_1fr]">
                    <span class="truncate text-sm text-gray-700 dark:text-gray-300" title="{{ $label }}">{{ $label }}</span>
                    <span class="space-y-1">
                        @foreach ($series as $si => $s)
                            @php $v = $s['values'][$i] ?? 0; @endphp
                            <span class="flex items-center gap-2">
                                <span class="h-2.5 rounded-full transition-all" style="width: {{ max(0.5, $v / $max * 100) }}%; background: {{ $palette[$si % 5] }}"></span>
                                <span class="shrink-0 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ $format($v) }}</span>
                            </span>
                        @endforeach
                    </span>
                </li>
            @endforeach
        </ul>
        @if (count($labels) > count($shown))
            <p class="mt-3 text-xs text-gray-500">{{ __('Showing the first :n of :total. See the table below for everything.', ['n' => count($shown), 'total' => count($labels)]) }}</p>
        @endif
        @include('filament.reports.partials.legend', ['series' => $series, 'palette' => $palette])
    </figure>
@endif
