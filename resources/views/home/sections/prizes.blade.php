@if (count($content->prizes))
    <section id="prizes" class="grain overflow-hidden bg-zinc-950 py-24 text-zinc-100 md:py-32">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <div class="grid gap-6 border-t border-white/15 pt-6 md:grid-cols-12">
                <p class="eyebrow !text-zinc-100/50 md:col-span-3" data-reveal><span class="text-accent">{{ $number }}</span> &nbsp;/&nbsp; {{ __('Prizes') }}</p>
                <h2 class="font-display text-4xl leading-[0.95] font-bold sm:text-6xl md:col-span-9" data-reveal>{{ __('Worth showing up for.') }}</h2>
            </div>
            <ul class="mt-14 divide-y divide-white/15 border-y border-white/15">
                @foreach ($content->prizes as $i => $prize)
                    <li class="grid items-baseline gap-4 py-8 md:grid-cols-12" data-reveal style="--reveal-index: {{ $i }}">
                        <span class="font-mono text-xs text-zinc-100/50 md:col-span-3">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="text-2xl font-semibold md:col-span-4">{{ $prize['title'] ?? '' }}</span>
                        <span class="text-sm text-zinc-100/60 md:col-span-3">{{ $prize['description'] ?? '' }}</span>
                        <span class="font-display text-4xl font-bold text-accent md:col-span-2 md:text-right">{{ $prize['amount'] ?? '' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
