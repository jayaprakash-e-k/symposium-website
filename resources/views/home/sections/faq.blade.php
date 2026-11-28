@php $faqs = collect($content->faqs)->filter(fn ($f) => filled($f['question'] ?? null)); @endphp
@if ($faqs->isNotEmpty())
    <section id="faq" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('FAQ')" :title="__('Questions, answered.')" />
        <div class="mt-12 md:ms-[25%]">
            @foreach ($faqs as $i => $faq)
                <details class="group border-b border-rule" data-reveal style="--reveal-index: {{ $i % 5 }}" @if ($i === 0) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-6 text-xl font-semibold [&::-webkit-details-marker]:hidden">
                        {{ $faq['question'] }}
                        <span class="relative h-4 w-4 shrink-0" aria-hidden="true">
                            <span class="absolute inset-x-0 top-1/2 h-px bg-ink"></span>
                            <span class="absolute inset-y-0 left-1/2 w-px bg-ink transition-transform duration-300 group-open:rotate-90"></span>
                        </span>
                    </summary>
                    <p class="max-w-3xl pb-6 whitespace-pre-line text-ink-soft">{{ $faq['answer'] ?? '' }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endif
