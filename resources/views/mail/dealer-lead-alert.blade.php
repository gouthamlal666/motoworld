@php $isSeller = $lead instanceof \App\Models\SellerSubmission; @endphp
<x-mail-layout :subject="$isSeller ? 'New sell request' : 'New enquiry'">
    <h1 style="margin:0 0 12px;font-size:20px;color:#0d0d0d;">{{ $isSeller ? 'New sell-your-car request' : 'New buyer enquiry' }}</h1>
    @include('mail.partials.rows', ['rows' => $isSeller ? [
        'Vehicle' => $lead->vehicle_title, 'Registration' => $lead->registration, 'Mileage' => number_format($lead->mileage).' mi',
        'Asking' => $lead->asking_price ? '£'.number_format($lead->asking_price) : 'Wants an offer', 'Finance owing' => $lead->outstanding_finance ? 'YES' : 'No',
        'Seller' => $lead->name, 'Phone' => $lead->phone, 'Email' => $lead->email, 'Postcode' => $lead->postcode,
    ] : [
        'Car' => $lead->car?->full_title ?? 'General', 'Name' => $lead->name, 'Phone' => $lead->phone, 'Email' => $lead->email,
        'Call time' => $lead->preferred_call_time, 'Finance' => $lead->finance_interest, 'Message' => $lead->message,
    ]])
    @include('mail.partials.button', ['url' => $isSeller ? route('admin.sellers', ['id' => $lead->id]) : route('admin.enquiries', ['id' => $lead->id]), 'label' => 'Open in admin'])
</x-mail-layout>
