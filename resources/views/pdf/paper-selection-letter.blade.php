@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    .letter { padding: 30px 52px 34px; font-size: 12px; line-height: 1.6; }
    .letterhead td { vertical-align: middle; padding-bottom: 12px; }
    .college { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 19px; letter-spacing: -0.4px; line-height: 1.1; }
    .facts td { width: 50%; padding: 10px 14px 12px; vertical-align: top; background: #f4f2ec; border-top: 2px solid #111113; }
    .facts td.next { border-left: 1px solid #d6d3ca; }
    .fact { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 14px; letter-spacing: -0.2px; margin-top: 3px; }
@endsection

@section('body')
    <div class="ink" style="height: 10px;"></div>
    @include('pdf.partials.strip')
    <div class="letter">
        <table class="letterhead">
            <tr>
                @if ($collegeLogo)
                    <td style="width: 70px;"><img src="{{ $collegeLogo }}" class="logo" style="max-width: 58px;"></td>
                @endif
                <td>
                    <div class="college">{{ $branding->college_name }}</div>
                    @if ($branding->college_tagline)
                        <div class="muted" style="font-size: 10px; margin-top: 2px;">{{ $branding->college_tagline }}</div>
                    @endif
                    @if ($branding->college_address)
                        <div class="muted" style="font-size: 10px;">{{ $branding->college_address }}</div>
                    @endif
                </td>
                <td style="text-align: right;" class="eyebrow"><span class="primary">{{ $symposium->fullName() }}</span><br>{{ __('Selection letter') }}</td>
                @if ($accreditationLogo)
                    <td style="width: 70px; text-align: right;"><img src="{{ $accreditationLogo }}" class="logo" style="max-width: 58px;"></td>
                @endif
            </tr>
        </table>
        <div class="rule-heavy" style="margin-bottom: 20px;"></div>

        <table style="margin-bottom: 18px;" class="mono">
            <tr style="font-size: 10px;">
                <td>{{ __('Ref:') }} {{ \App\Services\PdfService::selectionLetterReference($paper) }}</td>
                <td style="text-align: right;">{{ __('Date:') }} {{ ($paper->reviewed_at ?? now())->format('d M Y') }}</td>
            </tr>
        </table>

        <p style="margin: 0 0 4px;">{{ __('To,') }}</p>
        @foreach ($registration->members as $member)
            <div><strong>{{ $member->participant->user->name }}</strong> ({{ $member->participant->code }}) — {{ $member->participant->college }}</div>
        @endforeach

        <p class="display" style="margin: 20px 0 12px; font-size: 14px;">{{ __('Subject: Selection for :event', ['event' => $event->name]) }}</p>

        <p>{{ __('Dear participant(s),') }}</p>
        <p>
            {{ __('We are pleased to inform you that your paper titled') }}
            <strong>“{{ $paper->title }}”</strong>
            {{ __('has been reviewed by our committee and selected for presentation at :event, part of :name organised by :college.', ['event' => $event->name, 'name' => $symposium->fullName(), 'college' => $branding->college_name]) }}
        </p>

        <table class="facts" style="margin: 16px 0;">
            <tr>
                <td><div class="eyebrow">{{ __('Date & time') }}</div><div class="fact">{{ $event->starts_at?->format('l, d M Y · h:i A') ?? __('To be announced') }}</div></td>
                <td class="next"><div class="eyebrow">{{ __('Venue') }}</div><div class="fact">{{ $event->venue ?? $symposium->venue ?? __('To be announced') }}</div></td>
            </tr>
        </table>

        <p>{{ __('Please report to the venue at least 15 minutes before the scheduled time with this letter, your participant pass and a valid college ID card. Kindly bring your presentation on a storage device as a backup.') }}</p>

        @if ($event->rules)
            <p style="margin-bottom: 4px;"><strong>{{ __('Guidelines') }}</strong></p>
            <div style="white-space: pre-line;">{{ $event->rules }}</div>
        @endif

        <p style="margin-top: 18px;">{{ __('We congratulate you and look forward to your presentation.') }}</p>

        @if (count($signatures ?? []))
            <table style="margin-top: 26px;">
                <tr>
                    @if (count($signatures) === 1)<td></td>@endif
                    @foreach ($signatures as $signature)
                        <td style="width: 220px; text-align: center; vertical-align: bottom; padding-left: {{ $loop->first ? 0 : 24 }}px;">
                            <div style="height: 48px;">@if ($signature['image'])<img src="{{ $signature['image'] }}" alt="" style="max-height: 48px; max-width: 180px;">@endif</div>
                            <div style="border-top: 1px solid #111113; padding-top: 6px;"><strong>{{ $signature['name'] }}</strong><br><span class="muted">{{ $signature['designation'] }}</span></div>
                        </td>
                    @endforeach
                </tr>
            </table>
        @else
            <table style="margin-top: 46px;">
                <tr>
                    <td></td>
                    <td style="width: 220px; text-align: center; border-top: 1px solid #111113; padding-top: 6px;">
                        {{ __('Organising Committee') }}<br>
                        <span class="muted">{{ $symposium->fullName() }}</span>
                    </td>
                </tr>
            </table>
        @endif
    </div>
@endsection
