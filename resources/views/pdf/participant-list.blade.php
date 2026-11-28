@extends('pdf.layout')

@section('styles')
    .head td { vertical-align: middle; }
@endsection

@section('body')
    <table class="head" style="margin-bottom: 12px;">
        <tr>
            @if ($logo)
                <td style="width: 70px;"><img src="{{ $logo }}" class="logo"></td>
            @endif
            <td>
                <h1 style="font-size: 16px;">{{ $title }}</h1>
                <div class="muted">{{ $symposium->fullName() }} · {{ $branding->college_name }}</div>
            </td>
            <td style="text-align: right;" class="muted">
                {{ __('Generated :date', ['date' => now()->format('d M Y, h:i A')]) }}<br>
                {{ trans_choice(':count participant|:count participants', $participants->count(), ['count' => $participants->count()]) }}
            </td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 28px;">#</th>
                <th style="width: 70px;">{{ __('ID') }}</th>
                <th>{{ __('Name') }}</th>
                <th style="width: 82px;">{{ __('Mobile') }}</th>
                <th>{{ __('Email') }}</th>
                <th>{{ __('College') }}</th>
                <th>{{ __('Department') }}</th>
                <th style="width: 62px;">{{ __('Year') }}</th>
                <th style="width: 70px;">{{ __('Roll no.') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($participants as $index => $participant)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><strong>{{ $participant->code }}</strong></td>
                    <td>{{ $participant->user?->name }}</td>
                    <td>{{ $participant->user?->phone }}</td>
                    <td>{{ $participant->user?->email }}</td>
                    <td>{{ $participant->college }}</td>
                    <td>{{ $participant->department }}</td>
                    <td>{{ $participant->degree }} {{ $participant->year_of_study }}</td>
                    <td>{{ $participant->college_roll_no }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align: center; padding: 20px;" class="muted">{{ __('No participants.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
