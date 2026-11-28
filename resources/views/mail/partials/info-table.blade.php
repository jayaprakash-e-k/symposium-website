{{-- $rows: array<string, string|null> label => value (escaped) --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:20px 0; border:1px solid #e5e7eb; border-radius:8px; border-collapse:separate; overflow:hidden;">
    @foreach (collect($rows)->filter(fn ($value) => filled($value)) as $label => $value)
        <tr>
            <td class="stack" width="38%" style="padding:11px 14px; background-color:{{ $theme->tint() }}; font-size:13px; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; vertical-align:top;">{{ $label }}</td>
            <td class="stack" style="padding:11px 14px; font-size:14px; color:#111827; border-bottom:1px solid #e5e7eb; vertical-align:top;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
