@extends('pdf.layout')

@section('body')
    @include('pdf.partials.masthead', ['title' => $title, 'meta' => [
        __('Generated :date', ['date' => now()->format('d M Y, h:i A')]),
        trans_choice(':count participant|:count participants', $participants->count(), ['count' => $participants->count()]),
    ]])

    <table class="grid" style="margin-top: 12px;">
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
                    <td class="mono muted">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="mono"><strong>{{ $participant->code }}</strong></td>
                    <td><strong>{{ $participant->user?->name }}</strong></td>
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
