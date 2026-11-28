<section id="contact" class="mx-auto max-w-7xl px-4 pt-24 sm:px-8 md:pt-32">
    <div class="relative overflow-hidden rounded-[2.5rem] bg-brand px-6 py-16 text-white sm:px-14 sm:py-20" data-reveal>
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 left-1/3 h-80 w-80 rounded-full bg-accent/30 blur-3xl"></div>
        <p class="eyebrow !text-white/85"><span class="font-semibold text-white">{{ $number }}</span> &nbsp;/&nbsp; {{ __('Join us') }}</p>
        <h2 class="relative mt-6 max-w-4xl font-display text-5xl leading-[0.92] font-bold sm:text-7xl">{{ $registrationOpen ? __('Your seat is waiting.') : __('See you at the venue.') }}</h2>
        <div class="relative mt-10 flex flex-wrap gap-3">
            @if ($registrationOpen)
                <a href="{{ route('register') }}" class="inline-flex items-center gap-3 rounded-full bg-white px-6 py-3 text-sm font-semibold text-zinc-900 transition hover:bg-accent">{{ __('Register now') }} <span aria-hidden="true">&rarr;</span></a>
            @endif
            <a href="{{ route('contact') }}" class="inline-flex items-center gap-3 rounded-full border border-white/40 px-6 py-3 text-sm font-semibold transition hover:bg-white/10">{{ __('Ask a question') }}</a>
        </div>
        @php $people = array_merge($contact->faculty_coordinators, $contact->student_coordinators); @endphp
        @if ($content->show_contacts && count($people))
            <ul class="relative mt-14 grid gap-6 border-t border-white/20 pt-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($people as $person)
                    <li>
                        <p class="font-semibold">{{ $person['name'] ?? '' }}</p>
                        @if (! empty($person['role']))<p class="text-sm text-white/85">{{ $person['role'] }}</p>@endif
                        @if (! empty($person['phone']))<a href="tel:{{ preg_replace('/[^0-9+]/', '', $person['phone']) }}" class="link-underline font-mono text-sm text-white/90">{{ $person['phone'] }}</a>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
