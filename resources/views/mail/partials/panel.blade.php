{{-- $tone: info|success|warning ; $slot via @include with 'body' (escaped string) --}}
@php
    $colors = [
        'success' => ['#ecfdf5', '#047857', '#a7f3d0'],
        'warning' => ['#fffbeb', '#b45309', '#fde68a'],
        'info' => [$theme->tint(), $theme->primary(), $theme->tint(0.75)],
    ][$tone ?? 'info'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:20px 0;">
    <tr>
        <td style="padding:14px 16px; background-color:{{ $colors[0] }}; border:1px solid {{ $colors[2] }}; border-radius:8px; font-size:14px; line-height:1.55; color:{{ $colors[1] }};">
            @if (! empty($title))<strong style="display:block; margin-bottom:4px;">{{ $title }}</strong>@endif
            {{ $body }}
        </td>
    </tr>
</table>
