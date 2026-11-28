@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    .frame { position: absolute; top: 18px; left: 18px; right: 18px; bottom: 18px; border: 6px solid {{ $theme->primary() }}; }
    .inner { position: absolute; top: 30px; left: 30px; right: 30px; bottom: 30px; border: 1.5px solid {{ $theme->accent() }}; }
    .content { position: absolute; top: 58px; left: 70px; right: 70px; text-align: center; }
    .title { font-size: 34px; font-weight: bold; color: {{ $theme->primary() }}; letter-spacing: 3px; text-transform: uppercase; }
    .subtitle { font-size: 13px; color: #6b7280; letter-spacing: 2px; text-transform: uppercase; }
    .name { font-size: 28px; font-weight: bold; color: #111827; border-bottom: 1px solid #d1d5db; display: inline-block; padding: 0 30px 4px; margin: 10px 0 8px; }
    .text { font-size: 14px; color: #374151; line-height: 1.7; }
    .badge { display: inline-block; margin-top: 6px; padding: 6px 18px; background: {{ $theme->accent() }}; color: #111827; font-weight: bold; font-size: 14px; border-radius: 20px; }
    .signs { position: absolute; bottom: 64px; left: 110px; right: 110px; }
    .signs td { width: 33%; text-align: center; font-size: 11px; color: #374151; }
    .line { border-top: 1px solid #6b7280; margin: 0 24px 4px; }
@endsection

@section('body')
    <div class="frame"></div>
    <div class="inner"></div>

    <div class="content">
        <table>
            <tr>
                <td style="width: 90px; text-align: left;">@if ($collegeLogo)<img src="{{ $collegeLogo }}" class="logo">@endif</td>
                <td style="text-align: center;">
                    <div style="font-size: 15px; font-weight: bold; color: #111827;">{{ $branding->college_name }}</div>
                    @if ($branding->college_tagline)<div class="muted" style="font-size: 10px;">{{ $branding->college_tagline }}</div>@endif
                    <div class="primary" style="font-size: 13px; font-weight: bold; margin-top: 3px;">{{ $symposium->fullName() }}@if ($symposium->tagline) — {{ $symposium->tagline }}@endif</div>
                </td>
                <td style="width: 90px; text-align: right;">@if ($logo && $logo !== $collegeLogo)<img src="{{ $logo }}" class="logo">@elseif ($accreditationLogo)<img src="{{ $accreditationLogo }}" class="logo">@endif</td>
            </tr>
        </table>

        <div style="margin-top: 22px;" class="title">{{ $result ? __('Certificate of Merit') : __('Certificate of Participation') }}</div>
        <div class="subtitle" style="margin-top: 4px;">{{ __('This is proudly presented to') }}</div>

        <div class="name">{{ $participant->user->name }}</div>

        <div class="text">
            {{ __('of :college', ['college' => $participant->college]) }}
            @if ($participant->department)({{ $participant->department }})@endif
            <br>
            @if ($result)
                {{ __('for securing') }}
                <br><span class="badge">{{ $result->positionLabel() }}</span><br>
                {{ __('in :event held on :date.', ['event' => $event->name, 'date' => ($event->starts_at ?? $symposium->starts_at)?->format('d F Y') ?? now()->format('d F Y')]) }}
            @else
                {{ __('for participating in :event held on :date.', ['event' => $event->name, 'date' => ($event->starts_at ?? $symposium->starts_at)?->format('d F Y') ?? now()->format('d F Y')]) }}
            @endif
        </div>
        <div class="muted" style="font-size: 10px; margin-top: 8px;">{{ __('Participant ID: :code', ['code' => $participant->code]) }}</div>
    </div>

    <table class="signs">
        <tr>
            <td><div class="line"></div>{{ __('Event Coordinator') }}</td>
            <td><div class="line"></div>{{ __('Head of the Department') }}</td>
            <td><div class="line"></div>{{ __('Principal') }}</td>
        </tr>
    </table>
@endsection
