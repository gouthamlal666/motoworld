{{--
    Sales invoice body — inline styles only so the same markup renders in e-mail
    clients and on the printable page. VAT margin scheme: VAT is never itemised.
--}}
@php
    $c = config('motoworld');
    $inv = $c['invoicing'];
    $money = fn ($v) => '£'.number_format((float) $v, 2);
    $cell = 'padding:9px 12px;border-top:1px solid #eeeeee;';
    $sale->loadMissing('items', 'payments', 'financeProvider');
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e5e5;border-radius:12px;border-collapse:separate;font-size:13px;line-height:19px;color:#262626;margin:0 0 8px;">
    <tr><td style="padding:18px 18px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
            <td valign="top">
                <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#8a8a8a;">Sales invoice</div>
                <div style="font-size:22px;font-weight:800;color:#0d0d0d;">{{ $sale->invoice_number }}</div>
                <div style="color:#737373;">Date: {{ $sale->sale_date->format('j F Y') }}</div>
                @if ($sale->status === 'cancelled')<div style="color:#b32927;font-weight:800;">CANCELLED</div>@endif
            </td>
            <td valign="top" align="right" style="color:#525252;">
                <strong style="color:#0d0d0d;">{{ $c['company_name'] }}</strong><br>
                {{ $c['address'] ?: $c['location'] }}<br>
                {{ $c['phone_display'] }} · {{ $c['email'] }}<br>
                VAT No: {{ $c['vat_number'] }}
            </td>
        </tr></table>
    </td></tr>
    <tr><td style="padding:8px 18px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
            <td valign="top" width="50%" style="padding-right:8px;">
                <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a8a8a;">Billed to</div>
                <strong style="color:#0d0d0d;">{{ $sale->customer_name }}</strong><br>
                @if ($sale->customer_address){{ $sale->customer_address }}<br>@endif
                {{ collect([$sale->customer_phone, $sale->customer_email])->filter()->join(' · ') }}
            </td>
            <td valign="top" width="50%" style="padding-left:8px;">
                <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a8a8a;">Vehicle</div>
                <strong style="color:#0d0d0d;">{{ $sale->vehicle_description }}</strong><br>
                @if ($sale->registration)Reg: <strong>{{ $sale->registration }}</strong><br>@endif
                @if ($sale->vin)VIN: {{ $sale->vin }}<br>@endif
                @if ($sale->mileage)Mileage: {{ number_format($sale->mileage) }} miles @endif
            </td>
        </tr></table>
    </td></tr>
    <tr><td style="padding:8px 18px 4px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
            <tr style="background:#fafafa;"><td style="padding:9px 12px;font-weight:700;color:#525252;">Description</td><td style="padding:9px 12px;font-weight:700;color:#525252;text-align:right;">Amount</td></tr>
            <tr><td style="{{ $cell }}">{{ $sale->vehicle_description }}{{ $sale->registration ? ' ('.$sale->registration.')' : '' }}</td><td style="{{ $cell }}text-align:right;">{{ $money($sale->sale_price) }}</td></tr>
            @if ((float) $sale->discount > 0)
                <tr><td style="{{ $cell }}">Discount</td><td style="{{ $cell }}text-align:right;">−{{ $money($sale->discount) }}</td></tr>
            @endif
            @foreach ($sale->items as $item)
                <tr><td style="{{ $cell }}">{{ $item->description }}</td><td style="{{ $cell }}text-align:right;">{{ $money($item->amount) }}</td></tr>
            @endforeach
            <tr><td style="{{ $cell }}font-weight:800;color:#0d0d0d;">Total</td><td style="{{ $cell }}text-align:right;font-weight:800;color:#0d0d0d;font-size:15px;">{{ $money($sale->total) }}</td></tr>
            @if ((float) $sale->part_exchange_allowance > 0)
                <tr><td style="{{ $cell }}">Less part exchange{{ $sale->part_exchange_registration ? ' – '.$sale->part_exchange_registration : '' }}{{ $sale->part_exchange_description ? ' ('.$sale->part_exchange_description.')' : '' }}</td><td style="{{ $cell }}text-align:right;">−{{ $money($sale->part_exchange_allowance) }}</td></tr>
            @endif
            @if ((float) $sale->finance_amount > 0)
                <tr><td style="{{ $cell }}">Less finance advance{{ $sale->financeProvider ? ' – '.$sale->financeProvider->name : '' }}</td><td style="{{ $cell }}text-align:right;">−{{ $money($sale->finance_amount) }}</td></tr>
            @endif
            @foreach ($sale->payments as $p)
                <tr><td style="{{ $cell }}">Paid {{ $p->paid_on->format('j M Y') }} – {{ \App\Models\Sale::PAYMENT_TYPES[$p->method] ?? $p->method }}{{ $p->reference ? ' ('.$p->reference.')' : '' }}</td><td style="{{ $cell }}text-align:right;">−{{ $money($p->amount) }}</td></tr>
            @endforeach
            <tr style="background:{{ $sale->balance_due > 0 ? '#fbf3f2' : '#ecfdf5' }};"><td style="{{ $cell }}font-weight:800;color:#0d0d0d;">Balance due</td><td style="{{ $cell }}text-align:right;font-weight:800;font-size:16px;color:{{ $sale->balance_due > 0 ? '#b32927' : '#047857' }};">{{ $sale->balance_due > 0 ? $money($sale->balance_due) : 'PAID' }}</td></tr>
        </table>
    </td></tr>
    <tr><td style="padding:10px 18px 16px;color:#525252;font-size:12px;line-height:18px;">
        Payment: <strong>{{ \App\Models\Sale::PAYMENT_METHODS[$sale->payment_method] ?? $sale->payment_method }}</strong>
        · Handover: {{ \App\Models\Sale::HANDOVER[$sale->handover] ?? $sale->handover }}{{ $sale->handed_over_at ? ' ('.$sale->handed_over_at->format('j M Y').')' : '' }}
        @if ($sale->warranty_months)· Warranty: {{ $sale->warranty_months }} months{{ $sale->warranty_provider ? ' ('.$sale->warranty_provider.')' : '' }}@endif
        @if ($sale->notes)<div style="margin-top:8px;white-space:pre-line;color:#262626;">{{ $sale->notes }}</div>@endif
        @if ($sale->balance_due > 0 && $inv['bank_account_number'])
            <div style="margin-top:8px;padding:10px 12px;background:#fafafa;border-radius:8px;">
                <strong>Pay by bank transfer:</strong> {{ $inv['bank_account_name'] ?: $c['company_name'] }} · {{ $inv['bank_name'] }} · Sort code {{ $inv['bank_sort_code'] }} · Account {{ $inv['bank_account_number'] }} · Reference <strong>{{ $sale->invoice_number }}</strong>
            </div>
        @endif
        @if ($inv['vat_margin_scheme'])<div style="margin-top:8px;font-style:italic;">{{ $inv['margin_scheme_notice'] }}</div>@endif
        <div style="margin-top:4px;">{{ $inv['payment_terms'] }} Your statutory rights under the Consumer Rights Act 2015 are not affected.</div>
    </td></tr>
</table>
