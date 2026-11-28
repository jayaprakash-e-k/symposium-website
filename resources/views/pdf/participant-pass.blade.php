@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    .badge { margin: 22px 26px; border: 1px solid #e5e7eb; border-radius: 18px; overflow: hidden; }
    .head { background: {{ $theme->primary() }}; color: {{ $theme->onPrimary() }}; padding: 16px 20px 54px; }
    .head .name { font-size: 19px; font-weight: bold; letter-spacing: 0.5px; }
    .head .college { font-size: 9px; opacity: 0.85; }
    .ribbon { display: inline-block; background: {{ $theme->accent() }}; color: #111827; font-size: 8px; font-weight: bold; letter-spacing: 2px; padding: 3px 9px; border-radius: 10px; text-transform: uppercase; }
    .card { margin: -40px 18px 0; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 16px 18px; }
    .label { font-size: 8px; text-transform: uppercase; letter-spacing: 1.2px; color: #6b7280; }
    .person { font-size: 18px; font-weight: bold; color: #111827; margin: 2px 0 6px; }
    .code { font-family: 'DejaVu Sans Mono', monospace; font-size: 22px; font-weight: bold; letter-spacing: 3px; color: {{ $theme->primary() }}; }
    .meta { font-size: 10px; color: #374151; }
    .qr { width: 132px; height: 132px; }
    .section { padding: 14px 24px 0; }
    .events td { padding: 5px 0; border-bottom: 1px dashed #e5e7eb; font-size: 9.5px; }
    .chip { display: inline-block; background: {{ $theme->tint() }}; color: {{ $theme->primary() }}; border-radius: 8px; padding: 6px 10px; font-size: 9.5px; }
    .tear { border-top: 1px dashed #d1d5db; margin: 16px 24px 0; }
@endsection

@section('body')
    <div class="badge">
        <div class="head">
            <table>
                <tr>
                    @if ($logo)
                        <td style="width: 58px; vertical-align: middle;"><img src="{{ $logo }}" style="max-height: 46px; max-width: 50px; background: #fff; border-radius: 8px; padding: 3px;"></td>
                    @endif
                    <td style="vertical-align: middle;">
                        <div class="name">{{ $symposium->fullName() }}</div>
                        <div class="college">{{ $branding->college_name }}</div>
                    </td>
                    <td style="text-align: right; vertical-align: top;"><span class="ribbon">{{ __('Participant') }}</span></td>
                </tr>
            </table>
        </div>

        <div class="card">
            <table>
                <tr>
                    <td style="vertical-align: top; padding-right: 10px;">
                        <div class="label">{{ __('Name') }}</div>
                        <div class="person">{{ $participant->user->name }}</div>
                        <div class="label">{{ __('Participant ID') }}</div>
                        <div class="code">{{ $participant->code }}</div>
                        <div class="meta" style="margin-top: 8px;">{{ $participant->college }}</div>
                        <div class="meta muted">{{ $participant->department }} · {{ $participant->degree }} {{ $participant->year_of_study }}</div>
                    </td>
                    @if (! empty($qr))
                        <td style="width: 140px; text-align: center; vertical-align: top;">
                            <img src="{{ $qr }}" class="qr" alt="">
                            <div class="label" style="margin-top: 2px;">{{ __('Scan at check-in') }}</div>
                        </td>
                    @endif
                </tr>
            </table>
        </div>

        <div class="section">
            <table>
                <tr>
                    <td><span class="chip">{{ $symposium->starts_at?->format('D, d M Y · h:i A') ?? __('Date to be announced') }}</span></td>
                    <td style="text-align: right;"><span class="chip">{{ $symposium->venue ?? $branding->college_short_name }}</span></td>
                </tr>
            </table>
        </div>

        @if ($events->isNotEmpty())
            <div class="section">
                <div class="label" style="margin-bottom: 2px;">{{ __('Registered events') }}</div>
                <table class="events">
                    @foreach ($events as $event)
                        <tr>
                            <td><strong>{{ $event->name }}</strong></td>
                            <td style="text-align: right;" class="muted">{{ $event->starts_at?->format('d M, h:i A') }}{{ $event->venue ? ' · '.$event->venue : '' }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        <div class="tear"></div>
        <p class="footer-note" style="margin: 10px 24px 16px; text-align: center;">
            {{ __('Carry this pass and your college ID card. The QR code is for organisers only and is valid for this edition.') }}
        </p>
    </div>
@endsection
