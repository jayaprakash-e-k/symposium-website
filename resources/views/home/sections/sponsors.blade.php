@php use App\Support\Branding; @endphp
@if ($sponsors->isNotEmpty())
    <section id="sponsors" class="mx-auto max-w-7xl px-4 py-24 sm:px-8 md:py-32">
        <x-section-heading :number="$number" :eyebrow="__('Partners')" :title="__('Made possible by.')" />
        <div class="mt-14 space-y-12">
            @foreach ($sponsors as $tier => $group)
                <div data-reveal>
                    <p class="eyebrow">{{ ucfirst($tier) }} {{ $tier === 'partner' ? __('partners') : __('sponsors') }}</p>
                    <ul @class(['mt-4 grid gap-px overflow-hidden rounded-2xl border border-rule bg-rule', 'grid-cols-1 sm:grid-cols-2' => $tier === 'title', 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5' => $tier !== 'title'])>
                        @foreach ($group as $sponsor)
                            <li>
                                <a @if ($sponsor->url && str_starts_with($sponsor->url, 'https://')) href="{{ $sponsor->url }}" target="_blank" rel="noopener sponsored" @endif class="flex h-full items-center justify-center bg-paper p-8 transition hover:bg-paper-2 {{ $tier === 'title' ? 'min-h-40' : 'min-h-28' }}">
                                    @if ($logo = Branding::url($sponsor->logo))
                                        <img src="{{ $logo }}" alt="{{ $sponsor->name }}" loading="lazy" class="max-h-14 w-auto opacity-70 grayscale transition hover:opacity-100 hover:grayscale-0">
                                    @else
                                        <span class="text-center font-display text-xl font-bold">{{ $sponsor->name }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
@endif
