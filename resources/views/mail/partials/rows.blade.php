{{-- Key/value summary box. $rows = ['Label' => 'value', …]; empty values are skipped. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e5e5;border-radius:12px;border-collapse:separate;margin:18px 0;font-size:14px;">
    @isset($title)<tr><td colspan="2" style="padding:12px 16px;background:#fafafa;border-bottom:1px solid #e5e5e5;border-radius:12px 12px 0 0;font-weight:700;color:#0d0d0d;">{{ $title }}</td></tr>@endisset
    @foreach (array_filter($rows, fn ($v) => $v !== null && $v !== '') as $label => $value)
        <tr>
            <td style="padding:10px 16px;color:#737373;border-top:{{ $loop->first ? '0' : '1px solid #f0f0f0' }};width:45%;">{{ $label }}</td>
            <td style="padding:10px 16px;color:#0d0d0d;font-weight:600;text-align:right;border-top:{{ $loop->first ? '0' : '1px solid #f0f0f0' }};">{{ $value }}</td>
        </tr>
    @endforeach
</table>
