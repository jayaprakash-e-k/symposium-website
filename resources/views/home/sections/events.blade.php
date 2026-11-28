@php use App\Support\Money; @endphp
@if ($events->isNotEmpty())
    <section id="events" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('Events')" :title="__('Compete. Create. Celebrate.')" :lead="__('Technical challenges and non-technical fun — individual or as a team.')">
            <div class="mt-8 flex flex-wrap gap-2" data-filter-group="events" role="toolbar" aria-label="{{ __('Filter events') }}">
                <button type="button" data-filter="all" aria-pressed="true" class="rounded-full border border-rule px-4 py-1.5 font-mono text-xs tracking-wider uppercase transition hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-paper">{{ __('All') }}</button>
                @foreach (\App\Enums\EventCategory::cases() as $category)
                    <button type="button" data-filter="{{ $category->value }}" aria-pressed="false" class="rounded-full border border-rule px-4 py-1.5 font-mono text-xs tracking-wider uppercase transition hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-paper">{{ $category->getLabel() }}</button>
                @endforeach
            </div>
        </x-section-heading>

        <ol class="mt-12 border-t border-rule" data-filter-target="events">
            @foreach ($events as $i => $event)
                <li data-filter-item="{{ $event->category->value }}" class="border-b border-rule" data-reveal style="--reveal-index: {{ $i % 4 }}">
                    <a href="{{ route('events.show', $event) }}" class="group grid grid-cols-12 items-baseline gap-4 py-7 transition-colors hover:bg-paper-2/70 md:px-4">
                        <span class="col-span-2 font-mono text-xs text-ink-soft md:col-span-1">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="col-span-10 md:col-span-5">
                            <span class="flex items-center gap-3 font-display text-2xl leading-tight font-bold transition group-hover:translate-x-2 sm:text-4xl">
                                {{ $event->name }}
                                @if ($event->is_featured)<span class="rounded-full bg-accent px-2 py-0.5 font-mono text-[10px] tracking-wider text-zinc-950 uppercase">{{ __('Featured') }}</span>@endif
                            </span>
                            <span class="mt-2 block max-h-0 overflow-hidden text-sm text-ink-soft opacity-0 transition-all duration-500 group-hover:max-h-24 group-hover:opacity-100 group-focus-visible:max-h-24 group-focus-visible:opacity-100">{{ \Illuminate\Support\Str::limit($event->description, 160) }}</span>
                        </span>
                        <span class="col-span-6 col-start-3 font-mono text-xs tracking-wider text-ink-soft uppercase md:col-span-2 md:col-start-auto">
                            {{ $event->category->getLabel() }}@if ($label = $event->departmentLabel()) · {{ $label }}@endif
                        </span>
                        <span class="col-span-4 text-sm md:col-span-2">{{ $event->starts_at?->format('d M · g:i A') }}</span>
                        <span class="col-span-6 col-start-3 text-sm md:col-span-1 md:col-start-auto">{{ $event->teamSizeLabel() }}</span>
                        <span class="col-span-4 flex items-center justify-between text-sm md:col-span-1">
                            {{ $event->isFree() ? __('Free') : Money::format($event->fee) }}
                            <span class="text-xl transition group-hover:-rotate-45 group-hover:text-brand" aria-hidden="true">&rarr;</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
