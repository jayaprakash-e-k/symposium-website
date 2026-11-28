@php
    $milestones = collect([
        [__('Registration opens'), $schedule->registration_opens_at],
        [__('Registration closes'), $schedule->registration_closes_at],
        [__('Paper submission deadline'), $schedule->paper_submission_deadline],
        [__('Results announced'), $schedule->results_announced_at],
    ])->merge(collect($schedule->milestones)->map(fn ($m) => [$m['label'] ?? '', isset($m['date']) ? \Carbon\CarbonImmutable::parse($m['date']) : null]))
      ->filter(fn ($m) => $m[1] !== null)->sortBy(fn ($m) => $m[1]);
@endphp
@if ($agenda->isNotEmpty() || $milestones->isNotEmpty())
    <section id="agenda" class="bg-paper-2/60 py-24 md:py-32">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <x-section-heading :number="$number" :eyebrow="__('Agenda')" :title="__('The day, minute by minute.')" />

            <div class="mt-14 grid gap-16 md:grid-cols-12">
                <div class="space-y-14 md:col-span-8 md:col-start-4">
                    @foreach ($agenda as $date => $dayEvents)
                        <div>
                            <h3 class="flex items-baseline gap-4 font-display text-3xl font-bold" data-reveal>
                                {{ \Carbon\Carbon::parse($date)->format('l') }}
                                <span class="font-mono text-sm font-normal text-ink-soft">{{ \Carbon\Carbon::parse($date)->format('d.m.Y') }}</span>
                            </h3>
                            <ol class="mt-6 border-s border-ink/20">
                                @foreach ($dayEvents as $i => $event)
                                    <li class="relative py-4 ps-8" data-reveal style="--reveal-index: {{ $i % 5 }}">
                                        <span class="absolute top-6 -start-[5px] h-2.5 w-2.5 rounded-full border-2 border-paper bg-brand" aria-hidden="true"></span>
                                        <div class="flex flex-wrap items-baseline gap-x-6 gap-y-1">
                                            <time datetime="{{ $event->starts_at->toIso8601String() }}" class="w-20 font-mono text-sm">{{ $event->starts_at->format('H:i') }}</time>
                                            <a href="{{ route('events.show', $event) }}" class="link-underline text-xl font-semibold">{{ $event->name }}</a>
                                            <span class="text-sm text-ink-soft">{{ $event->venue }}</span>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                </div>

                @if ($milestones->isNotEmpty())
                    <aside class="md:col-span-3 md:col-start-1 md:row-start-1">
                        <p class="eyebrow">{{ __('Key dates') }}</p>
                        <ul class="mt-4 divide-y divide-rule border-y border-rule">
                            @foreach ($milestones as [$label, $date])
                                <li @class(['py-3', 'opacity-50' => $date->isPast()]) data-reveal>
                                    <p class="font-mono text-xs">{{ $date->format('d M Y') }}</p>
                                    <p class="text-sm font-medium">{{ $label }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </div>
    </section>
@endif
