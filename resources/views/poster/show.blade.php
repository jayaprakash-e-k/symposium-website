<!DOCTYPE html>
{{-- Self-contained (fonts and images inlined) so a headless browser can render it from a file. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width={{ $width }}">
    <meta name="robots" content="noindex">
    <title>{{ __(':name poster', ['name' => trim($name.' '.$edition)]) }}</title>
    <style>
        @foreach ($fonts as $font)
        @font-face { font-family: '{{ $font['family'] }}'; font-weight: {{ $font['weight'] }}; font-style: normal; font-display: block; src: url({{ $font['src'] }}) format('woff2'); }
        @endforeach
        :root {
            --brand: {{ $brand }};
            --accent: {{ $accent }};
            --paper: #f4f2ec;
            --paper-2: #ebe8df;
            --ink: #111113;
            --ink-soft: #5b5a57;
            --rule: rgb(17 17 19 / 0.14);
            --sans: 'Instrument Sans', system-ui, sans-serif;
            --display: 'Space Grotesk', 'Instrument Sans', system-ui, sans-serif;
            --mono: 'JetBrains Mono', ui-monospace, monospace;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { width: {{ $width }}px; height: {{ $height }}px; }
        body { background: #1a1a1d; font-family: var(--sans); color: var(--ink); -webkit-font-smoothing: antialiased; }
        .poster { position: relative; width: {{ $width }}px; height: {{ $height }}px; overflow: hidden; background: var(--paper); isolation: isolate; display: flex; flex-direction: column; }
        .poster::after { content: ''; position: absolute; inset: 0; z-index: 5; pointer-events: none; opacity: .09; mix-blend-mode: multiply;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
        .grid { position: absolute; inset: 0 56px; z-index: -1; display: grid; grid-template-columns: repeat(12, 1fr); }
        .grid span { border-left: 1px solid var(--rule); }
        .grid span:last-child { border-right: 1px solid var(--rule); }
        .glow { position: absolute; z-index: -1; width: 720px; height: 720px; right: -260px; top: 150px; border-radius: 50%; background: radial-gradient(circle, color-mix(in srgb, var(--brand) 26%, transparent), transparent 68%); }

        .eyebrow { font-family: var(--mono); font-size: 15px; letter-spacing: .22em; text-transform: uppercase; color: var(--ink-soft); }
        .brand { color: var(--brand); }

        .top { padding: 56px 56px 0; display: flex; justify-content: space-between; align-items: center; gap: 24px; }
        .college { display: flex; align-items: center; gap: 16px; }
        .college img { height: 54px; width: auto; }
        .college b { display: block; font-family: var(--display); font-size: 21px; letter-spacing: -.01em; }
        .college small { display: block; margin-top: 2px; font-size: 13px; color: var(--ink-soft); }

        .title { padding: 34px 56px 0; }
        .name { font-family: var(--display); font-weight: 700; font-size: {{ $nameSize }}px; line-height: .8; letter-spacing: -.055em; white-space: nowrap; }
        .edition-row { display: flex; align-items: flex-end; gap: 28px; margin-top: 10px; padding-right: 196px; }
        .edition { font-family: var(--display); font-weight: 700; font-size: {{ (int) round($nameSize * 0.74) }}px; line-height: .8; letter-spacing: -.05em; color: transparent; -webkit-text-stroke: 2.5px var(--brand); }
        .edition-rule { flex: 1; height: 9px; background: var(--ink); margin-bottom: 14px; }
        .tagline { margin-top: 26px; max-width: 760px; font-size: 27px; line-height: 1.25; color: var(--ink-soft); }

        .facts { margin: 34px 56px 0; display: grid; grid-template-columns: 1.25fr 1fr 1fr; border-top: 2px solid var(--ink); }
        .fact { padding: 18px 20px 0 0; }
        .fact + .fact { padding-left: 20px; border-left: 1px solid var(--rule); }
        .fact dt { font-family: var(--mono); font-size: 13px; letter-spacing: .2em; text-transform: uppercase; color: var(--ink-soft); }
        .fact dd { margin-top: 8px; font-family: var(--display); font-weight: 700; font-size: 34px; line-height: 1.02; letter-spacing: -.02em; }
        .fact dd small { display: block; margin-top: 6px; font-family: var(--sans); font-weight: 500; font-size: 16px; letter-spacing: 0; color: var(--ink-soft); line-height: 1.3; }

        .events { margin: 34px 56px 0; flex: 1; min-height: 0; }
        .events h2 { display: flex; justify-content: space-between; align-items: baseline; padding-bottom: 10px; border-bottom: 1px solid var(--rule); }
        .events ol { list-style: none; display: grid; grid-template-columns: 1fr 1fr; column-gap: 36px; }
        .events li { display: grid; grid-template-columns: 38px 1fr auto; align-items: baseline; gap: 10px; padding: 11px 0; border-bottom: 1px solid var(--rule); }
        .events .n { font-family: var(--mono); font-size: 13px; color: var(--brand); }
        .events .e { font-family: var(--display); font-weight: 700; font-size: 22px; letter-spacing: -.015em; line-height: 1.1; }
        .events .m { font-family: var(--mono); font-size: 12px; letter-spacing: .06em; text-transform: uppercase; color: var(--ink-soft); white-space: nowrap; }
        .events .more { margin-top: 10px; font-family: var(--mono); font-size: 13px; letter-spacing: .14em; text-transform: uppercase; color: var(--ink-soft); }

        .band { position: relative; margin-top: 28px; background: var(--ink); color: var(--paper); padding: 34px 56px 40px; display: grid; grid-template-columns: 1fr auto; gap: 40px; align-items: end; }
        .band::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 6px; background: linear-gradient(90deg, var(--brand), var(--accent)); }
        .band .eyebrow { color: rgb(244 242 236 / .6); }
        .cta { margin-top: 10px; font-family: var(--display); font-weight: 700; font-size: 56px; line-height: .95; letter-spacing: -.035em; }
        .cta span { color: var(--accent); }
        .url { margin-top: 14px; font-family: var(--mono); font-size: 19px; letter-spacing: .02em; color: #fff; }
        .meta { margin-top: 18px; display: flex; flex-wrap: wrap; gap: 10px 28px; font-size: 16px; color: rgb(244 242 236 / .75); }
        .meta b { color: #fff; font-weight: 600; }
        .contacts { margin-top: 16px; display: flex; flex-wrap: wrap; gap: 6px 26px; font-family: var(--mono); font-size: 13px; letter-spacing: .04em; color: rgb(244 242 236 / .6); }
        .qr { width: 196px; padding: 14px; background: var(--paper); border-radius: 20px; text-align: center; }
        .qr img { display: block; width: 168px; height: 168px; }
        .qr p { margin-top: 8px; font-family: var(--mono); font-size: 11px; letter-spacing: .2em; text-transform: uppercase; color: var(--ink); }

        .badge { position: absolute; right: 56px; width: 168px; height: 168px; }
        .badge svg { width: 100%; height: 100%; }
        .badge .dot { position: absolute; inset: 0; margin: auto; width: 62px; height: 62px; border-radius: 50%; background: var(--brand); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 30px; }
    </style>
</head>
<body>
<main class="poster" aria-label="{{ trim($name.' '.$edition) }}">
    <div class="grid" aria-hidden="true">@for ($i = 0; $i < 12; $i++)<span></span>@endfor</div>
    <div class="glow" aria-hidden="true"></div>

    <header class="top">
        <div class="college">
            @if ($logo)<img src="{{ $logo }}" alt="">@endif
            <div>
                <b>{{ $college }}</b>
                @if ($collegeTagline)<small>{{ $collegeTagline }}</small>@endif
            </div>
        </div>
        @if ($symposiumLogo)
            <img src="{{ $symposiumLogo }}" alt="" style="height: 54px; width: auto">
        @else
            <p class="eyebrow">{{ $collegeShort }}</p>
        @endif
    </header>

    <section class="title">
        <p class="eyebrow"><span class="brand">01</span> &nbsp;/&nbsp; {{ $organisers ?: __('Technical symposium') }}</p>
        <h1 class="name" style="margin-top: 28px">{{ $name }}</h1>
        <div class="edition-row">
            <span class="edition">{{ $edition }}</span>
            <span class="edition-rule"></span>
        </div>
        @if ($tagline)<p class="tagline">{{ $tagline }}</p>@endif
    </section>

    <div class="badge" aria-hidden="true" style="top: {{ 196 + (int) round($nameSize * 0.72) }}px">
        <svg viewBox="0 0 120 120">
            <defs><path id="c" d="M60,60 m-48,0 a48,48 0 1,1 96,0 a48,48 0 1,1 -96,0"/></defs>
            <text style="font-family: var(--mono); font-size: 9.5px; letter-spacing: .3em; text-transform: uppercase; fill: var(--ink)"><textPath href="#c">{{ __('Register now') }} · {{ $name }} · {{ $edition }} ·</textPath></text>
        </svg>
        <span class="dot">&nearr;</span>
    </div>

    <dl class="facts">
        <div class="fact">
            <dt>{{ __('When') }}</dt>
            <dd>{{ $dateLine ?? __('Dates soon') }}@if ($dayLine)<small>{{ $dayLine }}</small>@endif</dd>
        </div>
        <div class="fact">
            <dt>{{ __('Where') }}</dt>
            <dd style="font-size: 24px; line-height: 1.15">{{ $venue ?: $college }}</dd>
        </div>
        @if (count($highlights))
            <div class="fact">
                <dt>{{ $highlights[0]['label'] }}</dt>
                <dd>{{ $highlights[0]['value'] }}@if (isset($highlights[1]))<small>{{ $highlights[1]['value'] }} {{ \Illuminate\Support\Str::lower($highlights[1]['label']) }}</small>@endif</dd>
            </div>
        @else
            <div class="fact">
                <dt>{{ __('Events') }}</dt>
                <dd>{{ count($events) + $moreEvents }}</dd>
            </div>
        @endif
    </dl>

    @if (count($events))
        <section class="events">
            <h2><span class="eyebrow"><span class="brand">02</span> &nbsp;/&nbsp; {{ __('Events') }}</span><span class="eyebrow">{{ trans_choice(':count event|:count events', count($events) + $moreEvents) }}</span></h2>
            <ol>
                @foreach ($events as $i => $event)
                    <li>
                        <span class="n">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="e">{{ $event['name'] }}</span>
                        <span class="m">{{ $event['category'] ?? $event['team'] }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($moreEvents)<p class="more">+ {{ trans_choice(':count more event|:count more events', $moreEvents) }} {{ __('on the website') }}</p>@endif
        </section>
    @else
        <div style="flex: 1"></div>
    @endif

    <footer class="band">
        <div>
            <p class="eyebrow">{{ __('Registration') }}</p>
            <p class="cta">{{ __('Claim your seat') }}<span>.</span></p>
            <p class="url">{{ $registerHost }}</p>
            <p class="meta">
                <span>{{ __('Fee') }} <b>{{ $fee }}</b></span>
                @if ($deadline)<span>{{ __('Register by') }} <b>{{ $deadline }}</b></span>@endif
                @if ($paperDeadline)<span>{{ __('Papers by') }} <b>{{ $paperDeadline }}</b></span>@endif
            </p>
            @if (count($contacts) || $email)
                <p class="contacts">
                    @foreach ($contacts as $contact)
                        <span>{{ $contact['name'] }}@if (filled($contact['phone'] ?? null)) · {{ $contact['phone'] }}@endif</span>
                    @endforeach
                    @if ($email)<span>{{ $email }}</span>@endif
                </p>
            @endif
        </div>
        <div class="qr">
            <img src="{{ $qr }}" alt="{{ __('QR code to register') }}">
            <p>{{ __('Scan to register') }}</p>
        </div>
    </footer>
</main>
</body>
</html>
