@if ($gallery->isNotEmpty())
    <section id="gallery" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('Gallery')" :title="__('From previous editions.')">
            <a href="{{ route('gallery') }}" class="btn-line mt-8">{{ __('Open gallery') }} <span aria-hidden="true">&rarr;</span></a>
        </x-section-heading>
        <div class="mt-14 grid auto-rows-[11rem] grid-cols-2 gap-3 md:grid-cols-4 md:auto-rows-[14rem]">
            @foreach ($gallery as $i => $image)
                <figure @class(['group overflow-hidden rounded-2xl bg-paper-2', 'md:col-span-2 md:row-span-2' => $i === 0, 'md:col-span-2' => $i === 3]) data-reveal style="--reveal-index: {{ $i % 4 }}">
                    <img src="{{ \App\Support\ResponsiveImage::url($image->path, $i === 0 ? 1200 : 640) }}" srcset="{{ \App\Support\ResponsiveImage::srcset($image->path, [480, 800, 1200]) }}" sizes="{{ $i === 0 || $i === 3 ? '(min-width: 768px) 50vw, 100vw' : '(min-width: 768px) 25vw, 50vw' }}" alt="{{ $image->caption ?? __('Photo from a previous edition') }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                </figure>
            @endforeach
        </div>
    </section>
@endif
