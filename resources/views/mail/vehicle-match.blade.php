<x-mail-layout :subject="'We\'ve found your '.$car->make" :preheader="$car->full_title.' – '.$car->price_formatted">
    <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;color:#0d0d0d;">Good news, {{ Str::before($request->customer_name, ' ') }}!</h1>
    <p style="margin:0 0 16px;">You asked us to look out for a <strong>{{ $request->vehicle_label }}</strong> (ref {{ $request->reference }}). We think we've found a great match:</p>
    @include('mail.partials.rows', ['title' => $car->full_title, 'rows' => [
        'Price' => $car->price_formatted, 'Mileage' => number_format($car->mileage).' miles', 'Fuel / gearbox' => $car->fuel_type.' · '.$car->transmission, 'Colour' => $car->colour,
    ]])
    @include('mail.partials.button', ['url' => route('cars.show', $car), 'label' => 'See photos & full details'])
    <p style="margin:0;">Reply to this e-mail or call <a href="tel:{{ config('motoworld.phone_e164') }}" style="color:#b32927;font-weight:700;">{{ config('motoworld.phone_display') }}</a> to book a viewing before it goes.</p>
</x-mail-layout>
