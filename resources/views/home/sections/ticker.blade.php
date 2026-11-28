@if ($events->isNotEmpty())
    <section class="overflow-hidden border-y border-zinc-800 bg-zinc-950 py-5 text-zinc-100" aria-label="{{ __('Events at a glance') }}">
        <div class="animate-marquee flex w-max gap-10 hover:[animation-play-state:paused]">
            @foreach ([1, 2] as $copy)
                <ul class="flex shrink-0 items-center gap-10" @if ($copy === 2) aria-hidden="true" @endif>
                    @foreach ($events as $event)
                        <li class="flex items-center gap-10 font-display text-3xl font-bold whitespace-nowrap sm:text-5xl">
                            <a href="{{ route('events.show', $event) }}" @if ($copy === 2) tabindex="-1" @endif class="transition hover:text-accent">{{ $event->name }}</a>
                            <span class="text-accent" aria-hidden="true">✦</span>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </section>
@endif
