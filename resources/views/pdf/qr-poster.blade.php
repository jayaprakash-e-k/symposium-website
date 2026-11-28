@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    .top { background: {{ $theme->primary() }}; color: {{ $theme->onPrimary() }}; padding: 40px 48px 120px; }
    .eyebrow { font-size: 11px; letter-spacing: 4px; text-transform: uppercase; color: {{ $theme->accent() }}; font-weight: bold; }
    .title { font-size: 40px; font-weight: bold; margin-top: 10px; line-height: 1.1; }
    .sub { font-size: 15px; margin-top: 8px; opacity: 0.9; }
    .qr-card { margin: -90px auto 0; width: 380px; background: #fff; border: 1px solid #e5e7eb; border-radius: 24px; padding: 26px; text-align: center; }
    .qr-card img { width: 328px; height: 328px; }
    .steps { margin: 34px 64px 0; }
    .step td { padding: 8px 0; font-size: 13px; vertical-align: top; }
    .num { width: 34px; }
    .num span { display: inline-block; width: 24px; height: 24px; line-height: 24px; text-align: center; border-radius: 12px; background: {{ $theme->tint() }}; color: {{ $theme->primary() }}; font-weight: bold; }
    .url { margin: 28px 64px 0; text-align: center; font-family: 'DejaVu Sans Mono', monospace; font-size: 11px; color: #374151; word-wrap: break-word; }
@endsection

@section('body')
    <div class="top">
        <table>
            <tr>
                <td>
                    <div class="eyebrow">{{ $symposium->fullName() }}</div>
                    <div class="title">{{ __('Scan to register on the spot') }}</div>
                    <div class="sub">{{ $heading }}@if ($subheading) · {{ $subheading }}@endif</div>
                </td>
                @if ($logo)
                    <td style="width: 90px; text-align: right; vertical-align: top;"><img src="{{ $logo }}" style="max-height: 70px; max-width: 80px; background: #fff; border-radius: 12px; padding: 6px;"></td>
                @endif
            </tr>
        </table>
    </div>

    <div class="qr-card">
        <img src="{{ $qr }}" alt="">
    </div>

    <table class="steps">
        <tr class="step"><td class="num"><span>1</span></td><td>{{ __('Open your phone camera and point it at the QR code.') }}</td></tr>
        <tr class="step"><td class="num"><span>2</span></td><td>{{ __('Fill in your details and verify your email with the 6-digit code.') }}</td></tr>
        <tr class="step"><td class="num"><span>3</span></td><td>{{ __('Show your participant ID at the registration desk to pay and collect your pass.') }}</td></tr>
    </table>

    <p class="url">{{ $url }}</p>
    <p class="footer-note" style="text-align: center; margin-top: 24px;">{{ $branding->college_name }}</p>
@endsection
