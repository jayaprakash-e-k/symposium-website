@if ($content->about_text || $symposium->description || $symposium->vision)
    <section id="about" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('About')" :title="$content->about_heading ?: __('About the symposium')" />
        <div class="mt-14 grid gap-12 md:grid-cols-12">
            <blockquote class="font-display text-3xl leading-tight font-medium sm:text-4xl md:col-span-7 md:col-start-4" data-reveal>
                <span class="text-brand" aria-hidden="true">&ldquo;</span>{{ $content->about_text ?: $symposium->description }}<span class="text-brand" aria-hidden="true">&rdquo;</span>
            </blockquote>
            <div class="space-y-6 md:col-span-3 md:col-start-4 md:row-start-2" data-reveal>
                @if ($symposium->organizing_departments)
                    <div><p class="eyebrow">{{ __('Organised by') }}</p><p class="mt-1">{{ $symposium->organizing_departments }}</p></div>
                @endif
                <div><p class="eyebrow">{{ __('Hosted at') }}</p><p class="mt-1">{{ $branding->college_name }}</p></div>
            </div>
            @if ($symposium->vision)
                <div class="border-s-2 border-brand ps-6 md:col-span-4 md:col-start-8 md:row-start-2" data-reveal style="--reveal-index:1">
                    <p class="eyebrow">{{ __('Our vision') }}</p>
                    <p class="mt-2 text-lg text-ink-soft">{{ $symposium->vision }}</p>
                </div>
            @endif
        </div>
    </section>
@endif
