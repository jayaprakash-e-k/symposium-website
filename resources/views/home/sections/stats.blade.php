@php
    $items = collect();
    if ($stats) {
        $items = $items->merge([
            ['value' => $stats['events'], 'label' => __('Events'), 'live' => true],
            ['value' => $stats['participants'], 'label' => __('Participants'), 'live' => true],
            ['value' => $stats['colleges'], 'label' => __('Colleges'), 'live' => true],
        ])->filter(fn ($i) => $i['value'] > 0);
    }
    $items = $items->merge(collect($content->highlights)->filter(fn ($h) => filled($h['value'] ?? null))->map(fn ($h) => ['value' => $h['value'], 'label' => $h['label'] ?? '', 'live' => false]));
@endphp
@if ($items->isNotEmpty())
    <section class="border-y border-rule bg-paper-2/60" aria-label="{{ __('In numbers') }}">
        <dl class="mx-auto flex max-w-7xl flex-wrap px-4 sm:px-8">
            @foreach ($items->take(6) as $i => $item)
                <div @class([
                    'flex basis-1/2 flex-col justify-start py-10 pe-4 md:basis-0 md:flex-1 md:pe-6',
                    'md:border-s md:border-rule md:ps-6' => $i > 0,
                ]) data-reveal style="--reveal-index: {{ $i }}">
                    <dd class="order-1 font-display text-[clamp(2.25rem,4.2vw,3.75rem)] leading-none font-bold whitespace-nowrap tabular-nums">
                        @if ($item['live'])
                            <span data-count-to="{{ $item['value'] }}">{{ number_format($item['value']) }}</span>
                        @else
                            {{ $item['value'] }}
                        @endif
                    </dd>
                    <dt class="eyebrow order-2 mt-4 flex items-center gap-2">
                        @if ($item['live'])<span class="h-1.5 w-1.5 shrink-0 animate-pulse rounded-full bg-emerald-500" title="{{ __('Live') }}"></span>@endif
                        {{ $item['label'] }}
                    </dt>
                </div>
            @endforeach
        </dl>
    </section>
@endif
