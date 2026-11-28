@php($primary = $theme->primary())
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;">
    <tr>
        <td align="center" bgcolor="{{ $primary }}" style="border-radius:8px; background-color:{{ $primary }};">
            <a href="{{ $url }}" target="_blank" rel="noopener" style="display:inline-block; padding:13px 26px; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; font-size:15px; font-weight:600; line-height:1; color:{{ $theme->onPrimary() }}; text-decoration:none; border-radius:8px;">{{ $label }}</a>
        </td>
    </tr>
</table>
<p style="margin:0 0 16px 0; font-size:12px; line-height:1.5; color:#9ca3af; word-break:break-all;">
    {{ __('If the button does not work, copy this link into your browser:') }}<br>
    <a href="{{ $url }}" style="color:#6b7280;">{{ $url }}</a>
</p>
