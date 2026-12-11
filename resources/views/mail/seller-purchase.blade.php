<x-mail-layout :subject="'Purchase invoice '.$invoice->reference" :preheader="'Your '.$invoice->vehicle_description.' – agreed price £'.number_format($invoice->amount, 2)">
    <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;color:#0d0d0d;">Thank you for selling your car to us, {{ Str::before($invoice->seller_name, ' ') }}</h1>
    <p style="margin:0 0 16px;">This e-mail confirms that {{ config('motoworld.company_name') }} has agreed to buy your <strong>{{ $invoice->vehicle_description }}</strong> ({{ $invoice->registration }}). Your purchase invoice is below — please keep it for your records.</p>

    @include('documents.purchase-invoice', ['invoice' => $invoice, 'compact' => true])

    @include('mail.partials.button', ['url' => $invoice->publicUrl(), 'label' => 'View & print your invoice'])

    <p style="margin:0 0 8px;font-weight:700;color:#0d0d0d;">Before / at collection</p>
    <ul style="margin:0 0 12px;padding-left:20px;">
        <li>Hand over the V5C logbook, all keys, service book and any MOT certificates.</li>
        <li>Remove personal belongings, toll tags and private plates you want to keep.</li>
        <li>Tell DVLA you've sold the vehicle to the motor trade (we'll help you do this online) — any road tax refund is paid to you by DVLA.</li>
        <li>Cancel your insurance from the collection date.</li>
    </ul>
    <p style="margin:0;color:#737373;font-size:13px;">Questions about your payment? Reply to this e-mail quoting <strong>{{ $invoice->reference }}</strong>.</p>
</x-mail-layout>
