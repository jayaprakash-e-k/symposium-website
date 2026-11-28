<x-layouts.app :title="__('Gallery')">
    <x-page-header :title="__('Gallery')" />
    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 sm:px-6">
        @foreach ([__('Event photos') => $photos, __('Winners') => $winners] as $heading => $images)
            @if ($images->isNotEmpty())
                <section>
                    <h2 class="text-2xl font-semibold">{{ $heading }}</h2>
                    <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                        @foreach ($images as $image)
                            <a href="{{ $image->url() }}" target="_blank" rel="noopener">
                                <img src="{{ \App\Support\ResponsiveImage::url($image->path, 640) }}" srcset="{{ \App\Support\ResponsiveImage::srcset($image->path, [400, 640, 960]) }}" sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw" alt="{{ $image->caption ?? $heading }}" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover transition hover:opacity-90">
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
        @if ($photos->isEmpty() && $winners->isEmpty())
            <p class="text-center text-ink-soft">{{ __('Photos will be added after the event.') }}</p>
        @endif
    </div>
</x-layouts.app>
