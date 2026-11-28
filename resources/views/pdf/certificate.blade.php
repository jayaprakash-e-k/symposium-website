{{-- Built-in "Classic" certificate (editorial style), used when no designed template applies. --}}
@php
    /** @var \App\Enums\CertificateType $type */
    /** @var array<string, string> $values */
    $v = fn (string $key): string => (string) ($values[$key] ?? '');
    $rightLogo = $logo && $logo !== $collegeLogo ? $logo : $accreditationLogo;
@endphp
@extends('pdf.layout')

@section('page-margin', '0')

@section('styles')
    body { background: #f4f2ec; }
    .top-rule { position: absolute; top: 44px; left: 56px; right: 56px; height: 6px; background: #111113; }
    .content { position: absolute; top: 66px; left: 72px; right: 72px; }
    .college { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 15px; letter-spacing: -0.2px; }
    .title { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 58px; letter-spacing: -2.4px; line-height: 0.98; margin-top: 26px; }
    .name { font-family: 'Space Grotesk', 'DejaVu Sans', sans-serif; font-weight: bold; font-size: 38px; letter-spacing: -1.2px; line-height: 1.05; margin-top: 8px; }
    .text { font-size: 15px; color: #5b5a57; line-height: 1.55; margin-top: 12px; width: 760px; }
    .signs { position: absolute; top: 584px; left: 72px; width: 760px; }
    .signs td { padding-right: 26px; vertical-align: top; }
    .line { border-top: 1px solid #111113; padding-top: 6px; }
    .sig { height: 44px; }
    .sig img { max-height: 44px; max-width: 150px; }
    .sig-name { font-size: 11px; font-weight: bold; color: #111113; }
    .verify { position: absolute; bottom: 98px; right: 72px; width: 112px; background: #ffffff; border: 1px solid #111113; border-radius: 10px; padding: 6px; text-align: center; }
    .verify img { width: 98px; height: 98px; }
    .band { position: absolute; left: 0; right: 0; bottom: 0; }
    .band .inner { background: #111113; padding: 15px 72px 19px; }
    .band .eyebrow { color: #f4f2ec; }
@endsection

@section('body')
    <div class="top-rule"></div>

    <div class="content">
        <table>
            <tr>
                @if ($collegeLogo)
                    <td style="width: 62px; vertical-align: middle;"><img src="{{ $collegeLogo }}" class="logo" style="max-height: 48px; max-width: 50px;"></td>
                @endif
                <td style="vertical-align: middle;">
                    <div class="college">{{ $branding->college_name }}</div>
                    @if ($branding->college_tagline)<div class="muted" style="font-size: 10px; margin-top: 2px;">{{ $branding->college_tagline }}</div>@endif
                </td>
                <td style="vertical-align: middle; text-align: right;" class="eyebrow">
                    <span class="primary">{{ $symposium->fullName() }}</span>@if ($symposium->tagline)<br>{{ $symposium->tagline }}@endif
                </td>
                @if ($rightLogo)
                    <td style="width: 62px; vertical-align: middle; text-align: right;"><img src="{{ $rightLogo }}" class="logo" style="max-height: 48px; max-width: 50px;"></td>
                @endif
            </tr>
        </table>

        <div class="title">{{ $type->title() }}<span class="primary">.</span></div>

        <div class="rule-heavy" style="margin-top: 26px; border-top-width: 1px;"></div>
        <div class="eyebrow" style="margin-top: 20px; font-size: 8.5px;">{{ __('This is proudly presented to') }}</div>
        <div class="name">{{ $v('recipient.name') }}</div>

        <div class="text">
            @if ($v('participant.college') !== '')
                {{ __('of :college', ['college' => $v('participant.college')]) }}
                @if ($v('participant.department') !== '')({{ $v('participant.department') }})@endif
            @endif
            @switch($type)
                @case(\App\Enums\CertificateType::Winner)
                    {{ __('for securing') }}
                    <strong class="primary">{{ $v('position') }}</strong>
                    {{ __('in :event held on :date.', ['event' => $v('event.name'), 'date' => $v('event.date')]) }}
                    @break
                @case(\App\Enums\CertificateType::Coordinator)
                    {{ __('for successfully coordinating :event held on :date.', ['event' => $v('event.name') ?: $v('symposium.full_name'), 'date' => $v('event.date')]) }}
                    @break
                @case(\App\Enums\CertificateType::Participation)
                    {{ __('for participating in :event held on :date.', ['event' => $v('event.name'), 'date' => $v('event.date')]) }}
                    @break
                @default
                    @if ($v('event.name') !== '')
                        {{ __('in recognition of their contribution to :event held on :date.', ['event' => $v('event.name'), 'date' => $v('event.date')]) }}
                    @else
                        {{ __('in recognition of their contribution to :symposium.', ['symposium' => $v('symposium.full_name')]) }}
                    @endif
            @endswitch
        </div>
        @if ($v('participant.code') !== '')
            <div class="eyebrow" style="margin-top: 12px;">{{ __('Participant ID: :code', ['code' => $v('participant.code')]) }}</div>
        @endif
    </div>

    @if (count($signatories))
        <table class="signs">
            <tr>
                @foreach ($signatories as $signatory)
                    <td style="width: {{ round(100 / max(1, count($signatories)), 2) }}%">
                        @if (filled($signatory['image'] ?? null))
                            <div class="sig"><img src="{{ $signatory['image'] }}" alt=""></div>
                        @else
                            <div class="sig"></div>
                        @endif
                        @if (filled($signatory['name'] ?? null))
                            <div class="line sig-name">{{ $signatory['name'] }}</div>
                            <div class="eyebrow" style="margin-top: 2px;">{{ $signatory['designation'] }}</div>
                        @else
                            <div class="line eyebrow">{{ $signatory['label'] ?? '' }}</div>
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @if ($qr)
        <div class="verify">
            <img src="{{ $qr }}" alt="">
            <div class="eyebrow" style="font-size: 6px; letter-spacing: 1px; color: #111113;">{{ __('Scan to verify') }}</div>
        </div>
    @endif

    <div class="band">
        @include('pdf.partials.strip')
        <div class="inner">
            <table>
                <tr>
                    <td class="eyebrow">{{ $v('symposium.full_name') }}@if ($v('symposium.dates') !== '') · {{ $v('symposium.dates') }}@endif</td>
                    <td class="eyebrow" style="text-align: right;">@if ($v('certificate.code') !== ''){{ __('Verify') }} · {{ $v('certificate.code') }}@endif</td>
                </tr>
            </table>
        </div>
    </div>
@endsection
