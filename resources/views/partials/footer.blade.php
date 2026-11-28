@php use App\Support\Branding; @endphp
<footer class="grain mt-24 overflow-hidden bg-zinc-950 text-zinc-100">
    <div class="mx-auto max-w-7xl px-4 pt-16 sm:px-8">
        <div class="grid gap-12 md:grid-cols-12">
            <div class="md:col-span-5">
                <p class="eyebrow !text-zinc-100/50">{{ __('Organised by') }}</p>
                <p class="mt-3 font-display text-2xl font-bold">{{ $branding->college_name }}</p>
                @if ($branding->college_tagline)
                    <p class="mt-1 text-sm text-zinc-100/60">{{ $branding->college_tagline }}</p>
                @endif
                @if ($branding->college_address)
                    <p class="mt-4 text-sm whitespace-pre-line text-zinc-100/60">{{ $branding->college_address }}</p>
                @endif
                <div class="mt-6 flex items-center gap-3">
                    @foreach (array_filter([Branding::url($branding->college_logo), Branding::url($branding->accreditation_logo)]) as $logo)
                        <img src="{{ $logo }}" alt="" class="h-12 w-auto rounded-md bg-white p-1.5" loading="lazy">
                    @endforeach
                </div>
            </div>

            <nav class="md:col-span-3" aria-label="{{ __('Footer') }}">
                <p class="eyebrow !text-zinc-100/50">{{ __('Explore') }}</p>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a class="link-underline" href="{{ route('events.index') }}">{{ __('All events') }}</a></li>
                    <li><a class="link-underline" href="{{ route('gallery') }}">{{ __('Gallery') }}</a></li>
                    <li><a class="link-underline" href="{{ route('team') }}">{{ __('Team') }}</a></li>
                    <li><a class="link-underline" href="{{ route('register') }}">{{ __('Register') }}</a></li>
                    <li><a class="link-underline" href="{{ route('login') }}">{{ __('Sign in') }}</a></li>
                    <li><a class="link-underline" href="{{ route('contact') }}">{{ __('Contact') }}</a></li>
                </ul>
            </nav>

            <div class="md:col-span-4">
                <p class="eyebrow !text-zinc-100/50">{{ __('Say hello') }}</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @if ($contact->email)
                        <li><a class="link-underline" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a></li>
                    @endif
                    @if ($contact->phone)
                        <li><a class="link-underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phone) }}">{{ $contact->phone }}</a></li>
                    @endif
                </ul>
                @if (count($contact->social_links))
                    <ul class="mt-6 flex flex-wrap gap-2">
                        @foreach ($contact->social_links as $link)
                            @if (! empty($link['url']) && str_starts_with($link['url'], 'https://'))
                                <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-full border border-white/20 px-3 py-1 font-mono text-[11px] tracking-wider uppercase transition hover:border-white hover:bg-white hover:text-zinc-900">{{ $link['platform'] ?? __('Link') }} &nearr;</a></li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <p class="mt-16 font-display text-[clamp(4rem,17vw,15rem)] leading-[0.8] font-bold tracking-tighter text-zinc-100/[0.07] select-none" aria-hidden="true">{{ $symposium->name }}</p>
    </div>
    <div class="border-t border-white/10">
        <p class="mx-auto flex max-w-7xl flex-wrap justify-between gap-2 px-4 py-5 font-mono text-[11px] text-zinc-100/50 sm:px-8">
            <span>&copy; {{ now()->year }} {{ $branding->college_name }}</span>
            <span>{{ $branding->footer_credit }}</span>
        </p>
    </div>
</footer>
