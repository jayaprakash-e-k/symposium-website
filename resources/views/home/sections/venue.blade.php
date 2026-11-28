@if ($symposium->venue || $symposium->map_embed_url || $content->travel_info)
    <section id="venue" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('Venue')" :title="$symposium->venue ?: $branding->college_name" />
        <div class="mt-14 grid gap-10 md:grid-cols-12">
            @php $hasMap = $symposium->map_embed_url && str_starts_with($symposium->map_embed_url, 'https://www.google.com/maps/embed'); @endphp
            <div @class(['space-y-8', 'md:col-span-3' => $hasMap, 'grid gap-10 sm:grid-cols-2 sm:space-y-0 md:col-span-9 md:col-start-4 [&_p:not(.eyebrow)]:text-xl' => ! $hasMap]) data-reveal>
                @if ($branding->college_address)
                    <div><p class="eyebrow">{{ __('Address') }}</p><p class="mt-2 whitespace-pre-line">{{ $branding->college_name }}&#10;{{ $branding->college_address }}</p></div>
                @endif
                @if ($content->travel_info)
                    <div><p class="eyebrow">{{ __('Getting here') }}</p><p class="mt-2 text-sm whitespace-pre-line text-ink-soft">{{ $content->travel_info }}</p></div>
                @endif
            </div>
            @if ($hasMap)
                <div class="overflow-hidden rounded-3xl border border-rule md:col-span-9" data-reveal style="--reveal-index:1">
                    <iframe src="{{ $symposium->map_embed_url }}" class="h-[26rem] w-full border-0 grayscale transition duration-700 hover:grayscale-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Map to the venue') }}" allowfullscreen></iframe>
                </div>
            @endif
        </div>
    </section>
@endif
