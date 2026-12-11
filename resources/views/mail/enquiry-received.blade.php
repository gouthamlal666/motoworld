@php $e = $enquiry; $car = $e->car; @endphp
<x-mail-layout :subject="'Thanks for your enquiry'" :preheader="'We\'ll be in touch shortly about the '.($car?->full_title ?? 'car you asked about').'.'">
    <h1 style="margin:0 0 12px;font-size:22px;line-height:30px;color:#0d0d0d;">Thanks, {{ Str::before($e->name, ' ') }} — we'll be in touch</h1>
    <p style="margin:0 0 16px;">We've received your enquiry{{ $car ? ' about the '.$car->full_title : '' }}. A member of the team will contact you{{ $e->preferred_call_time && $e->preferred_call_time !== 'Any time' ? ' ('.strtolower($e->preferred_call_time).')' : '' }} — usually within a few hours during opening times.</p>
    @if ($car)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e5e5;border-radius:12px;margin:0 0 16px;"><tr>
            @if ($car->cover_url)<td width="140" style="padding:12px;"><img src="{{ $car->cover_thumb_url }}" alt="" width="128" style="display:block;width:128px;border-radius:8px;"></td>@endif
            <td style="padding:12px;font-size:14px;">
                <div style="font-weight:700;color:#0d0d0d;">{{ $car->full_title }}</div>
                <div style="color:#737373;">{{ number_format($car->mileage) }} miles · {{ $car->fuel_type }} · {{ $car->transmission }}</div>
                <div style="font-weight:800;color:#b32927;font-size:18px;margin-top:4px;">{{ $car->price_formatted }}</div>
                <a href="{{ route('cars.show', $car) }}" style="color:#b32927;font-size:13px;font-weight:700;">View car</a>
            </td>
        </tr></table>
    @endif
    <p style="margin:0;color:#737373;font-size:13px;">Need us sooner? Call <a href="tel:{{ config('motoworld.phone_e164') }}" style="color:#b32927;font-weight:700;">{{ config('motoworld.phone_display') }}</a>.</p>
</x-mail-layout>
