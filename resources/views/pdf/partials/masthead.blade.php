@php
    /**
     * Document header for lists and reports.
     *
     * @var string $title
     * @var list<string> $meta  Lines shown on the right.
     */
@endphp
<table style="margin-bottom: 8px;">
    <tr>
        @if ($logo)
            <td style="width: 64px; vertical-align: bottom; padding-bottom: 8px;"><img src="{{ $logo }}" class="logo" style="max-height: 46px; max-width: 54px;"></td>
        @endif
        <td style="vertical-align: bottom; padding-bottom: 8px;">
            <div class="eyebrow"><span class="primary">{{ $symposium->fullName() }}</span> &nbsp;/&nbsp; {{ $branding->college_name }}</div>
            <h1 style="font-size: 21px; margin-top: 5px;">{{ $title }}</h1>
        </td>
        <td style="vertical-align: bottom; text-align: right; padding-bottom: 8px;" class="eyebrow">
            @foreach ($meta as $line)
                <div style="margin-top: 3px;">{{ $line }}</div>
            @endforeach
        </td>
    </tr>
</table>
<div class="rule-heavy"></div>
@include('pdf.partials.strip')
