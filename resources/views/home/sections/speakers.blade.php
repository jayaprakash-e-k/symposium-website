@php use App\Support\Branding; @endphp
@if ($speakers->isNotEmpty())
    <section id="speakers" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('Speakers')" :title="__('Voices worth the trip.')" />
        <ul class="mt-14 grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($speakers as $i => $speaker)
                <li class="group" data-reveal style="--reveal-index: {{ $i % 4 }}">
                    <div class="relative aspect-[4/5] overflow-hidden rounded-2xl bg-paper-2">
                        @if ($photo = Branding::url($speaker->photo))
                            <img src="{{ \App\Support\ResponsiveImage::url($speaker->photo, 480) }}" srcset="{{ \App\Support\ResponsiveImage::srcset($speaker->photo, [320, 480, 800]) }}" sizes="(min-width: 768px) 25vw, 50vw" alt="{{ $speaker->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover grayscale transition duration-700 group-hover:scale-105 group-hover:grayscale-0">
                        @else
                            <span class="flex h-full items-center justify-center font-display text-7xl font-bold text-ink/15" aria-hidden="true">{{ collect(explode(' ', preg_replace('/^(Dr|Prof|Mr|Ms|Mrs)\.?\s+/i', '', $speaker->name)))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                        @endif
                        @if ($speaker->talk_at)
                            <span class="absolute top-3 left-3 rounded-full bg-paper/90 px-3 py-1 font-mono text-[11px] backdrop-blur">{{ $speaker->talk_at->format('d M · H:i') }}</span>
                        @endif
                    </div>
                    <h3 class="mt-5 text-lg leading-tight font-semibold">{{ $speaker->name }}</h3>
                    <p class="text-sm text-ink-soft">{{ collect([$speaker->designation, $speaker->organisation])->filter()->implode(', ') }}</p>
                    @if ($speaker->talk_title)
                        <p class="mt-3 border-t border-rule pt-3 text-sm">&ldquo;{{ $speaker->talk_title }}&rdquo;</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
