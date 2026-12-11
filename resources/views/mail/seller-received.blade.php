@php $s = $submission; @endphp
<x-mail-layout :subject="'We\'ve received your car details'" :preheader="'Thanks '.Str::before($s->name, ' ').' – we\'ll be in touch with an offer shortly.'">
    <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;color:#0d0d0d;">Thanks, {{ Str::before($s->name, ' ') }} — we've got your details</h1>
    <p style="margin:0 0 12px;">We've received the details of your <strong>{{ $s->vehicle_title }}</strong>. One of our buyers will review them and contact you by {{ strtolower(\App\Models\SellerSubmission::CONTACT_PREFERENCES[$s->contact_preference] ?? 'phone') }}, usually within one working day, with a no-obligation offer.</p>

    @include('mail.partials.rows', ['title' => 'Your vehicle · reference S-'.str_pad($s->id, 5, '0', STR_PAD_LEFT), 'rows' => [
        'Registration' => $s->registration,
        'Vehicle' => $s->vehicle_title,
        'Mileage' => number_format($s->mileage).' miles',
        'Fuel / gearbox' => $s->fuel_type.' · '.$s->transmission,
        'Outstanding finance' => $s->outstanding_finance ? 'Yes' : 'No',
        'Your asking price' => $s->asking_price ? '£'.number_format($s->asking_price) : 'Open to offers',
        'Photos received' => count($s->photos ?? []) ?: null,
    ]])

    <p style="margin:0 0 8px;font-weight:700;color:#0d0d0d;">What happens next</p>
    <ol style="margin:0 0 12px;padding-left:20px;">
        <li>We review your car and check its history.</li>
        <li>We e-mail you a written offer.</li>
        <li>If you accept, we arrange inspection and collection, and send you a purchase invoice.</li>
        <li>{{ config('motoworld.seller.payment_promise') }}</li>
    </ol>
    <p style="margin:0;color:#737373;font-size:13px;">Please have your V5C logbook, service history and all keys ready. If any detail above is wrong, just reply to this e-mail.</p>
</x-mail-layout>
