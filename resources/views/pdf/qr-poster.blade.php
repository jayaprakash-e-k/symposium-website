{{-- On-spot registration QR poster (A4 portrait), in the website's editorial style. --}}
@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    body { background: #f4f2ec; }
    .top { padding: 36px 52px 0; }
    .college { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 15px; letter-spacing: -0.2px; }
    .title { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 72px; line-height: 0.92; letter-spacing: -3.2px; margin-top: 14px; }
    .sub { font-size: 18px; color: #5b5a57; margin-top: 16px; line-height: 1.25; }
    .qr-card { margin: 28px auto 0; width: 372px; background: #ffffff; border: 2px solid #111113; border-radius: 26px; padding: 22px 22px 16px; text-align: center; }
    .qr-card img { width: 324px; height: 324px; }
    .steps { margin: 28px 52px 0; width: 690px; }
    .steps td { width: 33.33%; padding: 14px 16px 0 0; vertical-align: top; }
    .steps td.next { padding-left: 16px; border-left: 1px solid #d6d3ca; }
    .num { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 30px; letter-spacing: -1px; line-height: 1; color: {{ $theme->primary() }}; }
    .step { font-size: 12.5px; line-height: 1.4; margin-top: 6px; }
    .band { position: absolute; left: 0; right: 0; bottom: 0; }
    .band .inner { background: #111113; color: #f4f2ec; padding: 20px 52px 26px; }
    .url { font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: 11.5px; color: #ffffff; margin-top: 7px; word-wrap: break-word; }
@endsection

@section('body')
    <div class="top">
        <table>
            <tr>
                @if ($logo)
                    <td style="width: 62px; vertical-align: middle;"><img src="{{ $logo }}" style="max-height: 48px; max-width: 50px;"></td>
                @endif
                <td style="vertical-align: middle;">
                    <div class="college">{{ $branding->college_name }}</div>
                    @if ($branding->college_tagline)<div class="muted" style="font-size: 10px; margin-top: 2px;">{{ $branding->college_tagline }}</div>@endif
                </td>
                <td style="text-align: right; vertical-align: middle;" class="eyebrow">{{ $symposium->fullName() }}</td>
            </tr>
        </table>

        <div class="eyebrow" style="margin-top: 30px; font-size: 9px;"><span class="primary">01</span> &nbsp;/&nbsp; {{ __('On-spot registration') }}</div>
        <div class="title">{{ __('Scan to register on the spot') }}<span style="color: {{ $theme->accent() }};">.</span></div>
        <div class="sub"><strong style="color: #111113;">{{ $heading }}</strong>@if ($subheading) · {{ $subheading }}@endif</div>
    </div>

    <div class="qr-card">
        <img src="{{ $qr }}" alt="">
        <div class="eyebrow" style="color: #111113; font-size: 9px; letter-spacing: 2.4px;">{{ __('Point your phone camera here') }}</div>
    </div>

    <table class="steps rule-heavy">
        <tr>
            <td><div class="num">01</div><div class="step">{{ __('Open your phone camera and point it at the QR code.') }}</div></td>
            <td class="next"><div class="num">02</div><div class="step">{{ __('Fill in your details and verify your email with the 6-digit code.') }}</div></td>
            <td class="next"><div class="num">03</div><div class="step">{{ __('Show your participant ID at the registration desk to pay and collect your pass.') }}</div></td>
        </tr>
    </table>

    <div class="band">
        @include('pdf.partials.strip')
        <div class="inner">
            <div class="eyebrow" style="color: #a3a19b;">{{ __('No camera? Type this address') }}</div>
            <p class="url" style="margin-bottom: 0;">{{ $url }}</p>
        </div>
    </div>
@endsection
