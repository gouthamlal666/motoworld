<x-mail-layout :subject="'Invoice '.$sale->invoice_number" :preheader="'Invoice '.$sale->invoice_number.' for your '.$sale->vehicle_description">
    <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;color:#0d0d0d;">Congratulations on your new car, {{ Str::before($sale->customer_name, ' ') }}!</h1>
    <p style="margin:0 0 16px;">Thank you for buying your <strong>{{ $sale->vehicle_description }}</strong> from {{ config('motoworld.company_name') }}. Your invoice is below.@if ($sale->balance_due > 0) The balance due is <strong>£{{ number_format($sale->balance_due, 2) }}</strong>.@else It has been <strong>paid in full</strong> — thank you.@endif</p>

    @include('documents.sale-invoice', ['sale' => $sale, 'compact' => true])

    @include('mail.partials.button', ['url' => $sale->publicInvoiceUrl(), 'label' => 'View & print your invoice'])

    @if ($sale->warranty_months)
        <p style="margin:0 0 12px;">Your car comes with a <strong>{{ $sale->warranty_months }}-month warranty</strong>{{ $sale->warranty_provider ? ' with '.$sale->warranty_provider : '' }}. Your warranty documents will follow separately.</p>
    @endif
    @if (config('motoworld.google_review_url'))
        <p style="margin:0 0 12px;">Happy with your experience? We'd really appreciate a <a href="{{ config('motoworld.google_review_url') }}" style="color:#b32927;font-weight:700;">quick Google review</a>.</p>
    @endif
    <p style="margin:0;color:#737373;font-size:13px;">Any questions about your purchase? Reply to this e-mail quoting <strong>{{ $sale->invoice_number }}</strong>.</p>
</x-mail-layout>
