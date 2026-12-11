@php $s = $submission; @endphp
<x-mail-layout :subject="'Our offer for your '.$s->make.' '.$s->model" :preheader="'We can offer £'.number_format($s->offer_amount).' for your '.$s->vehicle_title.'.'">
    <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;color:#0d0d0d;">Hi {{ Str::before($s->name, ' ') }}, here's our offer</h1>
    <p style="margin:0 0 16px;">Thanks for giving us the chance to buy your <strong>{{ $s->vehicle_title }}</strong>. Based on the details and photos you sent, we'd like to offer:</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0d0d0d;border-radius:14px;margin:0 0 8px;"><tr><td style="padding:22px;text-align:center;">
        <div style="color:#a3a3a3;font-size:12px;letter-spacing:2px;text-transform:uppercase;">Our offer</div>
        <div style="color:#ffffff;font-size:38px;line-height:46px;font-weight:800;">£{{ number_format($s->offer_amount) }}</div>
        @if ($s->offer_valid_until)<div style="color:#e0857f;font-size:13px;">Valid until {{ $s->offer_valid_until->format('l j F Y') }}</div>@endif
    </td></tr></table>

    @if ($personalMessage)
        <div style="margin:18px 0;padding:14px 16px;border-left:4px solid #b32927;background:#fbf3f2;border-radius:0 10px 10px 0;white-space:pre-line;">{{ $personalMessage }}</div>
    @endif

    @include('mail.partials.rows', ['title' => 'Vehicle', 'rows' => [
        'Registration' => $s->registration,
        'Vehicle' => $s->vehicle_title,
        'Declared mileage' => number_format($s->mileage).' miles',
        'Your asking price' => $s->asking_price ? '£'.number_format($s->asking_price) : null,
        'Outstanding finance' => $s->outstanding_finance ? 'Yes – we settle it directly with your lender and pay you the balance' : 'None declared',
    ]])

    <p style="margin:0 0 8px;font-weight:700;color:#0d0d0d;">To accept</p>
    <p style="margin:0 0 12px;">Reply to this e-mail or call us on <a href="tel:{{ config('motoworld.phone_e164') }}" style="color:#b32927;font-weight:700;">{{ config('motoworld.phone_display') }}</a>. We'll book a convenient time to see the car and collect it. {{ config('motoworld.seller.payment_promise') }}</p>
    <p style="margin:0;color:#737373;font-size:12px;line-height:18px;">This offer is subject to an inspection confirming the vehicle matches the description provided, a clear HPI/history check, the V5C logbook in your name and all keys present. Any undisclosed damage, mileage discrepancy or outstanding finance may change the offer. Offer accepted under our terms v{{ $s->terms_version }}.</p>
</x-mail-layout>
