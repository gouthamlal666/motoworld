@props(['subject' => null, 'preheader' => null])
{{-- Table-based, inline-styled layout: renders consistently in Gmail, Outlook and Apple Mail. --}}
@php $c = config('motoworld'); @endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject ?? $c['company_name'] }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f3f3;font-family:Montserrat,'Segoe UI',Helvetica,Arial,sans-serif;color:#262626;-webkit-font-smoothing:antialiased;">
@isset($preheader)<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>@endisset
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f3f3;">
    <tr><td align="center" style="padding:28px 12px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;">
            <tr><td style="background:#0d0d0d;border-radius:16px 16px 0 0;padding:22px 28px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
                    <td><img src="{{ url('/images/logo-light.png') }}" alt="{{ $c['company_name'] }}" height="44" style="display:block;height:44px;border:0;"></td>
                    <td align="right" style="color:#a3a3a3;font-size:12px;line-height:18px;">{{ $c['phone_display'] }}<br>{{ $c['email'] }}</td>
                </tr></table>
            </td></tr>
            <tr><td style="background:#b32927;height:4px;font-size:0;line-height:0;">&nbsp;</td></tr>
            <tr><td style="background:#ffffff;padding:32px 28px;border-radius:0 0 16px 16px;font-size:15px;line-height:24px;">
                {{ $slot }}
                <p style="margin:28px 0 0;">Kind regards,<br><strong>The {{ $c['company_name'] }} team</strong></p>
            </td></tr>
            <tr><td style="padding:20px 28px;text-align:center;color:#8a8a8a;font-size:12px;line-height:18px;">
                {{ $c['company_name'] }} · {{ $c['address'] ?: $c['location'] }} · VAT No: {{ $c['vat_number'] }}<br>
                <a href="{{ url('/') }}" style="color:#8a8a8a;">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</a> · <a href="{{ url('/privacy') }}" style="color:#8a8a8a;">Privacy</a>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
