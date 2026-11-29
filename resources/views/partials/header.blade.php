@php
    use App\Support\Branding;
    $logo = Branding::url($branding->symposium_logo);
    $links = [
        ['events.index', __('Events'), 'events.*'],
        ['gallery', __('Gallery'), 'gallery'],
        ['team', __('Team'), 'team'],
        ['contact', __('Contact'), 'contact'],
    ];
@endphp
<header data-site-header class="group/header sticky top-0 z-40 border-b border-transparent transition-colors duration-300 data-[scrolled]:border-rule data-[scrolled]:bg-paper/85 data-[scrolled]:backdrop-blur-md">
    <nav class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-4 sm:px-8" aria-label="{{ __('Main') }}">
        <a href="{{ route('home') }}" class="group flex items-center gap-3" aria-label="{{ $symposium->fullName() }} — {{ __('home') }}">
            @if ($logo)
                <img src="{{ $logo }}" alt="" class="h-9 w-auto">
            @endif
            <span class="font-display text-xl font-bold">{{ $symposium->name }}<span class="text-brand">.</span></span>
            <span class="hidden font-mono text-[11px] text-ink-soft sm:inline">{{ $symposium->edition }}</span>
        </a>

        <ul class="hidden items-center gap-8 md:flex">
            @if (request()->routeIs('home'))
                <li><a href="#events" class="eyebrow link-underline !text-ink">{{ __('Events') }}</a></li>
                <li><a href="#agenda" class="eyebrow link-underline !text-ink">{{ __('Agenda') }}</a></li>
                <li><a href="#venue" class="eyebrow link-underline !text-ink">{{ __('Venue') }}</a></li>
                <li><a href="{{ route('team') }}" class="eyebrow link-underline !text-ink">{{ __('Team') }}</a></li>
                <li><a href="{{ route('contact') }}" class="eyebrow link-underline !text-ink">{{ __('Contact') }}</a></li>
            @else
                @foreach ($links as [$route, $label, $pattern])
                    <li><a href="{{ route($route) }}" @class(['eyebrow link-underline !text-ink', 'bg-[length:100%_1px]' => request()->routeIs($pattern)])>{{ $label }}</a></li>
                @endforeach
            @endif
        </ul>

        <div class="hidden items-center gap-3 md:flex">
            @auth
                <a href="{{ auth()->user()->participant ? route('dashboard') : url('/admin') }}" class="btn-ink !py-2.5">{{ auth()->user()->participant ? __('Dashboard') : __('Admin panel') }}</a>
            @else
                <a href="{{ route('login') }}" class="eyebrow link-underline !text-ink">{{ __('Sign in') }}</a>
                <a href="{{ route('register') }}" class="btn-ink !py-2.5">{{ __('Register') }} <span aria-hidden="true">&rarr;</span></a>
            @endauth
        </div>

        <button type="button" class="btn-line !px-4 !py-2 md:hidden" data-nav-toggle="#site-menu" aria-controls="site-menu" aria-expanded="false">{{ __('Menu') }}</button>
    </nav>

    <div id="site-menu" class="hidden border-t border-rule bg-paper px-4 pb-8 md:hidden">
        <ul class="divide-y divide-rule">
            <li><a href="{{ route('home') }}" class="block py-4 font-display text-3xl font-bold">{{ __('Home') }}</a></li>
            @foreach ($links as [$route, $label])
                <li><a href="{{ route($route) }}" class="block py-4 font-display text-3xl font-bold">{{ $label }}</a></li>
            @endforeach
        </ul>
        <div class="mt-6 flex flex-col gap-3">
            @auth
                <a href="{{ auth()->user()->participant ? route('dashboard') : url('/admin') }}" class="btn-ink justify-center">{{ __('Open dashboard') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-line w-full justify-center">{{ __('Sign out') }}</button></form>
            @else
                <a href="{{ route('register') }}" class="btn-ink justify-center">{{ __('Register') }}</a>
                <a href="{{ route('login') }}" class="btn-line justify-center">{{ __('Sign in') }}</a>
            @endauth
        </div>
    </div>

    @auth
        @if (auth()->user()->participant && request()->routeIs('dashboard', 'registrations.*', 'papers.*', 'feedback.*', 'payments.*', 'profile.*', 'participant.certificates', 'pass.card', 'events.register'))
            <div class="border-t border-rule bg-paper-2/60">
                <ul class="mx-auto flex max-w-7xl gap-6 overflow-x-auto px-4 py-2.5 whitespace-nowrap sm:px-8">
                    @foreach ([
                        'dashboard' => __('Overview'),
                        'pass.card' => __('My pass'),
                        'registrations.index' => __('My events'),
                        'payments.index' => __('Payments'),
                        'feedback.index' => __('Feedback'),
                        'participant.certificates' => __('Certificates'),
                        'profile.edit' => __('Profile'),
                    ] as $route => $label)
                        <li><a href="{{ route($route) }}" @class(['eyebrow link-underline', '!text-ink bg-[length:100%_1px]' => request()->routeIs(str_replace('.index', '.*', $route))])>{{ $label }}</a></li>
                    @endforeach
                    <li class="ms-auto">
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="eyebrow link-underline">{{ __('Sign out') }}</button></form>
                    </li>
                </ul>
            </div>
        @endif
    @endauth
</header>
