@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    .letter { padding: 34px 48px; font-size: 12px; line-height: 1.6; }
    .letterhead { border-bottom: 3px solid {{ $theme->primary() }}; padding-bottom: 12px; margin-bottom: 22px; }
    .letterhead td { vertical-align: middle; }
@endsection

@section('body')
    <div class="brand-bar" style="height: 10px;"></div>
    <div class="letter">
        <table class="letterhead">
            <tr>
                @if ($collegeLogo)
                    <td style="width: 76px;"><img src="{{ $collegeLogo }}" class="logo"></td>
                @endif
                <td style="text-align: center;">
                    <div style="font-size: 18px; font-weight: bold; color: #111827;">{{ $branding->college_name }}</div>
                    @if ($branding->college_tagline)
                        <div class="muted" style="font-size: 10px;">{{ $branding->college_tagline }}</div>
                    @endif
                    @if ($branding->college_address)
                        <div class="muted" style="font-size: 10px;">{{ $branding->college_address }}</div>
                    @endif
                    <div class="primary" style="font-size: 13px; font-weight: bold; margin-top: 4px;">{{ $symposium->fullName() }}</div>
                </td>
                @if ($accreditationLogo)
                    <td style="width: 76px; text-align: right;"><img src="{{ $accreditationLogo }}" class="logo"></td>
                @endif
            </tr>
        </table>

        <table style="margin-bottom: 18px;">
            <tr>
                <td>{{ __('Ref:') }} {{ strtoupper($symposium->participant_code_prefix) }}/PP/{{ str_pad((string) $paper->getKey(), max(4, $symposium->participant_code_digits), '0', STR_PAD_LEFT) }}</td>
                <td style="text-align: right;">{{ __('Date:') }} {{ ($paper->reviewed_at ?? now())->format('d M Y') }}</td>
            </tr>
        </table>

        <p style="margin: 0 0 4px;">{{ __('To,') }}</p>
        @foreach ($registration->members as $member)
            <div><strong>{{ $member->participant->user->name }}</strong> ({{ $member->participant->code }}) — {{ $member->participant->college }}</div>
        @endforeach

        <p style="margin: 20px 0 10px; font-weight: bold;">{{ __('Subject: Selection for :event', ['event' => $event->name]) }}</p>

        <p>{{ __('Dear participant(s),') }}</p>
        <p>
            {{ __('We are pleased to inform you that your paper titled') }}
            <strong>“{{ $paper->title }}”</strong>
            {{ __('has been reviewed by our committee and selected for presentation at :event, part of :name organised by :college.', ['event' => $event->name, 'name' => $symposium->fullName(), 'college' => $branding->college_name]) }}
        </p>

        <table class="tint" style="margin: 14px 0; border-radius: 8px;">
            <tr>
                <td style="padding: 10px 14px; width: 50%;"><span class="muted">{{ __('Date & time') }}</span><br><strong>{{ $event->starts_at?->format('l, d M Y · h:i A') ?? __('To be announced') }}</strong></td>
                <td style="padding: 10px 14px;"><span class="muted">{{ __('Venue') }}</span><br><strong>{{ $event->venue ?? $symposium->venue ?? __('To be announced') }}</strong></td>
            </tr>
        </table>

        <p>{{ __('Please report to the venue at least 15 minutes before the scheduled time with this letter, your participant pass and a valid college ID card. Kindly bring your presentation on a storage device as a backup.') }}</p>

        @if ($event->rules)
            <p style="margin-bottom: 4px;"><strong>{{ __('Guidelines') }}</strong></p>
            <div style="white-space: pre-line;">{{ $event->rules }}</div>
        @endif

        <p style="margin-top: 18px;">{{ __('We congratulate you and look forward to your presentation.') }}</p>

        <table style="margin-top: 46px;">
            <tr>
                <td></td>
                <td style="width: 220px; text-align: center; border-top: 1px solid #9ca3af; padding-top: 6px;">
                    {{ __('Organising Committee') }}<br>
                    <span class="muted">{{ $symposium->fullName() }}</span>
                </td>
            </tr>
        </table>
    </div>
@endsection
