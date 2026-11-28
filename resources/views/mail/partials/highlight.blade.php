{{-- $label, $value, $note, $tone (brand|success), $monospace — all escaped --}}
@php
    [$bg, $border, $fg] = ($tone ?? 'brand') === 'success'
        ? ['#ecfdf5', '1px solid #a7f3d0', '#065f46']
        : [$theme->tint(), '1px dashed '.$theme->primary(), $theme->primary()];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 20px 0;">
    <tr>
        <td align="center" style="padding:18px; background-color:{{ $bg }}; border:{{ $border }}; border-radius:10px;">
            <div style="font-size:12px; text-transform:uppercase; letter-spacing:1.5px; color:#6b7280;">{{ $label }}</div>
            <div style="font-size:{{ ($monospace ?? false) ? '34px' : '28px' }}; font-weight:700; letter-spacing:{{ ($monospace ?? false) ? '10px' : '2px' }}; color:{{ $fg }}; margin-top:4px; @if ($monospace ?? false) font-family:'SFMono-Regular', Menlo, Consolas, monospace; @endif">{{ $value }}</div>
            @if (filled($note ?? null))
                <div style="font-size:12px; color:#6b7280; margin-top:6px;">{{ $note }}</div>
            @endif
        </td>
    </tr>
</table>
