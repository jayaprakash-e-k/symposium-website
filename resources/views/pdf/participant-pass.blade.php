{{-- Participant pass / ID card (A5 portrait), in the website's editorial style. --}}
@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    body { background: #f4f2ec; }
    .head { background: #111113; color: #f4f2ec; padding: 14px 30px 20px; }
    .slot { width: 62px; height: 9px; margin: 0 auto 14px; background: #f4f2ec; border-radius: 5px; }
    .head .name { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 23px; letter-spacing: -0.6px; line-height: 1.05; color: #f4f2ec; }
    .head .eyebrow { color: #a3a19b; }
    .pill { display: inline-block; background: {{ $theme->accent() }}; color: #111113; font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 7.5px; font-weight: bold; letter-spacing: 1.8px; padding: 4px 10px; border-radius: 10px; text-transform: uppercase; }
    .section { padding: 0 30px; }
    .person { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 30px; letter-spacing: -0.9px; line-height: 1.02; margin-top: 7px; }
    .meta { font-size: 11px; margin-top: 7px; }
    .code { font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 25px; font-weight: bold; letter-spacing: 2px; color: {{ $theme->primary() }}; margin-top: 3px; }
    .qr-tile { width: 150px; background: #ffffff; border: 1px solid #111113; border-radius: 12px; padding: 7px 7px 6px; text-align: center; }
    .qr-tile img { width: 134px; height: 134px; }
    .facts td { width: 50%; padding: 10px 14px 0 0; vertical-align: top; }
    .facts td.next { padding-left: 14px; border-left: 1px solid #d6d3ca; }
    .fact { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 15px; letter-spacing: -0.3px; line-height: 1.15; margin-top: 4px; }
    .events td { padding: 7px 0; border-bottom: 1px solid #d6d3ca; vertical-align: baseline; }
    .events .n { width: 26px; font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 8px; color: {{ $theme->primary() }}; }
    .events .e { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 12.5px; letter-spacing: -0.2px; }
    .events .m { text-align: right; font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 7.5px; letter-spacing: 0.4px; text-transform: uppercase; color: #5b5a57; }
    .tear { border-top: 1px dashed #a3a19b; margin: 18px 30px 0; }
@endsection

@section('body')
    <div class="head">
        <div class="slot"></div>
        <table>
            <tr>
                @if ($logo)
                    <td style="width: 60px; vertical-align: middle;"><img src="{{ $logo }}" style="max-height: 46px; max-width: 48px; background: #f4f2ec; border-radius: 8px; padding: 4px;"></td>
                @endif
                <td style="vertical-align: middle;">
                    <div class="eyebrow">{{ $branding->college_name }}</div>
                    <div class="name" style="margin-top: 4px;">{{ $symposium->fullName() }}</div>
                </td>
                <td style="width: 104px; text-align: right; vertical-align: top;"><span class="pill">{{ __('Participant') }}</span></td>
            </tr>
        </table>
    </div>
    @include('pdf.partials.strip')

    <div class="section" style="margin-top: 22px;">
        <table>
            <tr>
                <td style="vertical-align: top; padding-right: 14px;">
                    <div class="eyebrow"><span class="primary">01</span> &nbsp;/&nbsp; {{ __('Pass holder') }}</div>
                    <div class="person">{{ $participant->user->name }}</div>
                    <div class="meta">{{ $participant->college }}</div>
                    <div class="meta muted" style="margin-top: 1px;">{{ $participant->department }} · {{ $participant->degree }} {{ $participant->year_of_study }}</div>
                    <div class="eyebrow" style="margin-top: 18px;">{{ __('Participant ID') }}</div>
                    <div class="code">{{ $participant->code }}</div>
                </td>
                @if (! empty($qr))
                    <td style="width: 150px; vertical-align: top;">
                        <div class="qr-tile">
                            <img src="{{ $qr }}" alt="">
                            <div class="eyebrow" style="color: #111113;">{{ __('Scan at check-in') }}</div>
                        </div>
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <div class="section" style="margin-top: 20px;">
        <table class="facts rule-heavy">
            <tr>
                <td>
                    <div class="eyebrow">{{ __('When') }}</div>
                    <div class="fact">{{ $symposium->starts_at?->format('D, d M Y · h:i A') ?? __('Date to be announced') }}</div>
                </td>
                <td class="next">
                    <div class="eyebrow">{{ __('Where') }}</div>
                    <div class="fact">{{ $symposium->venue ?? $branding->college_short_name }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if ($events->isNotEmpty())
        <div class="section" style="margin-top: 22px;">
            <table style="margin-bottom: 2px;">
                <tr>
                    <td class="eyebrow"><span class="primary">02</span> &nbsp;/&nbsp; {{ __('Registered events') }}</td>
                    <td class="eyebrow" style="text-align: right;">{{ trans_choice(':count event|:count events', $events->count(), ['count' => $events->count()]) }}</td>
                </tr>
            </table>
            <table class="events rule">
                @foreach ($events as $index => $event)
                    <tr>
                        <td class="n">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="e">{{ $event->name }}</td>
                        <td class="m">{{ $event->starts_at?->format('d M · h:i A') }}{{ $event->venue ? ' · '.$event->venue : '' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="tear"></div>
    <p class="footer-note" style="margin: 10px 30px 0; text-align: center; line-height: 1.6;">
        {{ __('Carry this pass and your college ID card. The QR code is for organisers only and is valid for this edition.') }}
    </p>
@endsection
