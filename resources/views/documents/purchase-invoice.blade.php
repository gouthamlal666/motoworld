{{--
    Purchase invoice / bill of sale (we are the buyer). Inline styles: used in the
    seller's e-mail and on the printable page. Includes seller declaration.
--}}
@php
    $c = config('motoworld');
    $money = fn ($v) => '£'.number_format((float) $v, 2);
    $cell = 'padding:9px 12px;border-top:1px solid #eeeeee;';
    $compact ??= false;
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e5e5;border-radius:12px;border-collapse:separate;font-size:13px;line-height:19px;color:#262626;margin:0 0 8px;">
    <tr><td style="padding:18px 18px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
            <td valign="top">
                <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#8a8a8a;">Purchase invoice · bill of sale</div>
                <div style="font-size:22px;font-weight:800;color:#0d0d0d;">{{ $invoice->reference }}</div>
                <div style="color:#737373;">Date: {{ $invoice->purchase_date->format('j F Y') }}</div>
                @if ($invoice->supplier_reference)<div style="color:#737373;">Supplier ref: {{ $invoice->supplier_reference }}</div>@endif
            </td>
            <td valign="top" align="right" style="color:#525252;">
                <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a8a8a;">Buyer</div>
                <strong style="color:#0d0d0d;">{{ $c['company_name'] }}</strong><br>
                {{ $c['address'] ?: $c['location'] }}<br>
                {{ $c['phone_display'] }} · VAT No: {{ $c['vat_number'] }}
            </td>
        </tr></table>
    </td></tr>
    <tr><td style="padding:8px 18px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
            <td valign="top" width="50%" style="padding-right:8px;">
                <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a8a8a;">Seller</div>
                <strong style="color:#0d0d0d;">{{ $invoice->supplier?->name ?? $invoice->seller_name }}</strong><br>
                @if ($invoice->seller_address){{ $invoice->seller_address }}<br>@endif
                {{ collect([$invoice->seller_phone, $invoice->seller_email])->filter()->join(' · ') }}
            </td>
            <td valign="top" width="50%" style="padding-left:8px;">
                <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a8a8a;">Vehicle</div>
                <strong style="color:#0d0d0d;">{{ $invoice->vehicle_description }}</strong><br>
                @if ($invoice->registration)Reg: <strong>{{ $invoice->registration }}</strong><br>@endif
                VIN: {{ $invoice->vin ?: 'to be confirmed at inspection' }}<br>
                @if ($invoice->mileage)Recorded mileage: {{ number_format($invoice->mileage) }} miles @endif
            </td>
        </tr></table>
    </td></tr>
    <tr><td style="padding:8px 18px 4px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
            <tr style="background:#fafafa;"><td style="padding:9px 12px;font-weight:700;color:#525252;">Description</td><td style="padding:9px 12px;font-weight:700;color:#525252;text-align:right;">Amount</td></tr>
            <tr><td style="{{ $cell }}">Agreed purchase price – {{ $invoice->vehicle_description }}</td><td style="{{ $cell }}text-align:right;font-weight:700;">{{ $money($invoice->amount) }}</td></tr>
            @if ((float) $invoice->vat_amount > 0)
                <tr><td style="{{ $cell }}">of which VAT</td><td style="{{ $cell }}text-align:right;">{{ $money($invoice->vat_amount) }}</td></tr>
            @endif
            @if ((float) $invoice->finance_settlement > 0)
                <tr><td style="{{ $cell }}">Less outstanding finance – settled by us directly with your lender</td><td style="{{ $cell }}text-align:right;">−{{ $money($invoice->finance_settlement) }}</td></tr>
            @endif
            <tr><td style="{{ $cell }}font-weight:800;color:#0d0d0d;">Payable to seller</td><td style="{{ $cell }}text-align:right;font-weight:800;font-size:15px;color:#0d0d0d;">{{ $money($invoice->net_to_seller) }}</td></tr>
            <tr><td style="{{ $cell }}">Payment method</td><td style="{{ $cell }}text-align:right;">{{ \App\Models\PurchaseInvoice::PAYMENT_METHODS[$invoice->payment_method] ?? $invoice->payment_method }}</td></tr>
            <tr style="background:{{ $invoice->payment_status === 'paid' ? '#ecfdf5' : '#fafafa' }};"><td style="{{ $cell }}font-weight:700;">Payment status</td><td style="{{ $cell }}text-align:right;font-weight:800;color:{{ $invoice->payment_status === 'paid' ? '#047857' : '#b45309' }};">
                @if ($invoice->payment_status === 'paid')
                    PAID{{ $invoice->paid_on ? ' '.$invoice->paid_on->format('j M Y') : '' }}{{ $invoice->payment_reference ? ' · ref '.$invoice->payment_reference : '' }}
                @elseif ($invoice->payment_status === 'part_paid')
                    {{ $money($invoice->amount_paid) }} paid · {{ $money($invoice->balance) }} to follow
                @else
                    To be paid on collection
                @endif
            </td></tr>
        </table>
    </td></tr>
    <tr><td style="padding:10px 18px 16px;color:#525252;font-size:12px;line-height:18px;">
        @if ($invoice->notes)<div style="margin-bottom:8px;white-space:pre-line;color:#262626;">{{ $invoice->notes }}</div>@endif
        <strong style="color:#262626;">Seller's declaration.</strong> The seller confirms they are the legal owner (or authorised to sell) the vehicle described above, that it is free from any finance or encumbrance other than any amount shown as settled above, that it has not been declared an insurance write-off unless disclosed, and that the recorded mileage is correct to the best of their knowledge. Ownership and risk pass to {{ $c['company_name'] }} on payment and handover of the vehicle, keys and V5C.
        @unless ($compact)
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:28px;"><tr>
                <td width="50%" style="padding-right:12px;"><div style="border-top:1px solid #a3a3a3;padding-top:6px;">Seller signature &amp; date</div></td>
                <td width="50%" style="padding-left:12px;"><div style="border-top:1px solid #a3a3a3;padding-top:6px;">For {{ $c['company_name'] }}</div></td>
            </tr></table>
        @endunless
    </td></tr>
</table>
