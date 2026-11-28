{{-- $members: iterable<array{name, code, leader}>, $heading — all escaped --}}
<p style="margin:24px 0 8px 0; font-size:16px; font-weight:600; color:#111827;">{{ $heading }}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px 0; border:1px solid #e5e7eb; border-radius:8px; border-collapse:separate;">
    @foreach ($members as $member)
        <tr>
            <td style="padding:10px 14px; font-size:14px; color:#111827; border-bottom:1px solid #e5e7eb;">
                {{ $member['name'] }}
                @if ($member['leader'])
                    <span style="font-size:11px; font-weight:600; color:{{ $theme->primary() }};">&nbsp;{{ __('LEADER') }}</span>
                @endif
            </td>
            <td align="right" style="padding:10px 14px; font-size:13px; color:#6b7280; border-bottom:1px solid #e5e7eb;">{{ $member['code'] }}</td>
        </tr>
    @endforeach
</table>
