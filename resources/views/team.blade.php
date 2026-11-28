@php use App\Support\Branding; @endphp
<x-layouts.app :title="__('Team')" :description="__('The people organising :name.', ['name' => $symposium->fullName()])" :schema="[app(\App\Support\Seo::class)->breadcrumbs([[__('Home'), route('home')], [__('Team'), route('team')]])]">
    <x-page-header :eyebrow="$symposium->fullName()" :title="__('The team behind it.')" :subtitle="__('Faculty, students and volunteers who make :name happen.', ['name' => $symposium->name])" />

    <div class="mx-auto max-w-7xl space-y-20 px-4 py-16 sm:px-8 md:py-24">
        @forelse ($groups as $key => $group)
            <section aria-labelledby="team-{{ $key }}">
                <div class="grid gap-6 border-t border-rule pt-6 md:grid-cols-12">
                    <p class="eyebrow md:col-span-3" data-reveal><span class="text-brand">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span> &nbsp;/&nbsp; {{ trans_choice(':count person|:count people', $group['members']->count()) }}</p>
                    <h2 id="team-{{ $key }}" class="font-display text-4xl font-bold sm:text-5xl md:col-span-9" data-reveal>{{ $group['label'] }}</h2>
                </div>

                <ul @class([
                    'mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 md:ms-[25%]',
                    'lg:grid-cols-3' => $group['members']->count() > 2,
                ])>
                    @foreach ($group['members'] as $i => $member)
                        <li class="group" data-reveal style="--reveal-index: {{ $i % 3 }}">
                            <div class="relative aspect-square overflow-hidden rounded-3xl bg-paper-2">
                                @if ($photo = Branding::url($member->photo))
                                    <img src="{{ \App\Support\ResponsiveImage::url($member->photo, 400) }}" srcset="{{ \App\Support\ResponsiveImage::srcset($member->photo, [240, 400, 640]) }}" sizes="(min-width: 768px) 20vw, 50vw" alt="{{ $member->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                                @else
                                    <span class="flex h-full items-center justify-center font-display text-7xl font-bold text-ink/15" aria-hidden="true">{{ collect(explode(' ', preg_replace('/^(Dr|Prof|Mr|Ms|Mrs)\.?\s+/i', '', $member->name)))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                                @endif
                                @if ($member->department)
                                    <span class="absolute top-3 left-3 rounded-full bg-paper/90 px-3 py-1 font-mono text-[11px] backdrop-blur">{{ $member->department->short_name }}</span>
                                @endif
                            </div>
                            <h3 class="mt-5 text-xl leading-tight font-semibold">{{ $member->name }}</h3>
                            @if ($member->role)
                                <p class="text-sm text-ink-soft">{{ $member->role }}</p>
                            @endif
                            @if ($member->bio)
                                <p class="mt-3 text-sm text-ink-soft">{{ $member->bio }}</p>
                            @endif
                            @php
                                $links = array_filter([
                                    'LinkedIn' => $member->linkedin_url && str_starts_with($member->linkedin_url, 'https://') ? $member->linkedin_url : null,
                                    'GitHub' => $member->github_url && str_starts_with($member->github_url, 'https://') ? $member->github_url : null,
                                ]);
                            @endphp
                            @if ($links || $member->email)
                                <ul class="mt-4 flex flex-wrap gap-2">
                                    @foreach ($links as $label => $url)
                                        <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-full border border-rule px-3 py-1 font-mono text-[11px] tracking-wider uppercase transition hover:border-ink">{{ $label }} &nearr;</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="text-ink-soft">{{ __('The team will be announced soon.') }}</p>
        @endforelse
    </div>
</x-layouts.app>
