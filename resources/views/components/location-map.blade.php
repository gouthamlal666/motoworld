{{-- Google Map + "visit us" card. No API key needed (standard embed). Used on the homepage and contact page. --}}
@props(['title' => 'Come and see the cars in person'])
@php
    $place = config('motoworld.map_query')
        ?: (config('motoworld.address') ?: config('motoworld.company_name').', '.config('motoworld.location'));
    $embed = 'https://www.google.com/maps?q='.urlencode($place).'&z=14&output=embed';
    $directions = 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($place);
    $todayKey = match (true) { now()->isSaturday() => 'Saturday', now()->isSunday() => 'Sunday', default => 'Mon – Fri' };
@endphp
<div {{ $attributes->merge(['class' => 'relative isolate overflow-hidden rounded-[2rem] bg-neutral-200 shadow-[0_30px_60px_-30px_rgb(13_13_13/.35)] ring-1 ring-black/5']) }} data-reveal="clip">
    <div class="grid lg:grid-cols-[400px_1fr]">
        {{-- Visit card --}}
        <div class="relative z-10 flex flex-col bg-ink-950 p-7 text-white sm:p-9">
            <div class="animate-drift pointer-events-none absolute -top-24 -left-24 -z-10 size-72 rounded-full bg-brand-600/25 blur-3xl" aria-hidden="true"></div>
            <p class="eyebrow !text-brand-400">Find us</p>
            <h2 class="mt-2 font-display text-2xl font-extrabold tracking-tight sm:text-3xl" data-split>{{ $title }}</h2>

            <ul class="mt-6 space-y-4 text-sm">
                <li class="flex gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/[.07] text-brand-400 ring-1 ring-white/10"><x-icon name="map-pin" class="size-5"/></span>
                    <span><span class="block text-neutral-400">Address</span><address class="font-semibold not-italic">{{ config('motoworld.showroom_address') ?: (config('motoworld.address') ?: config('motoworld.location')) }}</address><span class="block text-xs text-neutral-400">Viewings by appointment</span></span>
                </li>
                <li class="flex gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/[.07] text-brand-400 ring-1 ring-white/10"><x-icon name="clock" class="size-5"/></span>
                    <dl class="min-w-0 flex-1 space-y-1">
                        @foreach (config('motoworld.opening_hours') as $day => $hours)
                            <div @class(['flex justify-between gap-4', 'font-semibold text-white' => $day === $todayKey, 'text-neutral-400' => $day !== $todayKey])>
                                <dt>{{ $day }} @if ($day === $todayKey)<span class="ml-1 rounded-full bg-brand-500/20 px-1.5 py-0.5 text-[10px] font-bold tracking-wide text-brand-300 uppercase">Today</span>@endif</dt>
                                <dd>{{ $hours }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </li>
                <li class="flex gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/[.07] text-brand-400 ring-1 ring-white/10"><x-icon name="phone" class="size-5"/></span>
                    <span><span class="block text-neutral-400">Call before you visit</span><a href="tel:{{ config('motoworld.phone_e164') }}" class="font-semibold hover:text-brand-300">{{ config('motoworld.phone_display') }}</a></span>
                </li>
            </ul>

            <div class="mt-8 grid grid-cols-2 gap-2.5 lg:mt-auto lg:pt-8">
                <a href="{{ $directions }}" target="_blank" rel="noopener" class="btn-primary whitespace-nowrap"><x-icon name="map-pin" class="size-4"/>Directions</a>
                <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-glass whitespace-nowrap"><x-icon name="phone" class="size-4"/>Call us</a>
            </div>
        </div>

        {{-- Map --}}
        <div class="group relative h-[340px] sm:h-[420px] lg:h-auto lg:min-h-[480px]">
            <div class="absolute inset-0 grid place-items-center text-neutral-400" aria-hidden="true"><x-icon name="map-pin" class="size-10 animate-pulse"/></div>
            <iframe src="{{ $embed }}" title="Map showing Motoworld in {{ config('motoworld.location') }}"
                    class="absolute inset-0 size-full border-0 [filter:grayscale(.45)_contrast(1.05)] transition duration-700 group-hover:[filter:none]"
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        </div>
    </div>
</div>
