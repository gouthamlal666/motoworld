@props(['title' => null, 'description' => null, 'image' => null])
@php
    $pageTitle = $title ? $title.' | Motoworld Chelmsford' : 'Motoworld | Quality Used Cars in Chelmsford, Essex';
    $metaDescription = $description ?? 'Motoworld is an independent used car dealer in Chelmsford, Essex. Hand-picked, HPI-checked cars with a 90-day warranty, flexible finance and nationwide home delivery.';
    $nav = [
        ['Cars for sale', route('home').'#inventory', request()->routeIs('home', 'cars.*')],
        ['Sell your car', route('sell'), request()->routeIs('sell')],
        ['Gallery', route('gallery'), request()->routeIs('gallery')],
        ['About', route('about'), request()->routeIs('about')],
        ['Contact', route('contact'), request()->routeIs('contact')],
    ];
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="Motoworld">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($image)<meta property="og:image" content="{{ $image }}">@endif
    <meta name="theme-color" content="#0d0d0d">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800&display=swap" rel="stylesheet">
    <script>
        {{-- Pre-hide scroll-reveal content only when motion is allowed; un-hide if motion.js never boots. --}}
        (function (d) {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            d.classList.add('motion-ready');
            setTimeout(function () { if (!d.classList.contains('motion-booted')) d.classList.remove('motion-ready'); }, 2500);
        })(document.documentElement);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

<div class="hidden bg-ink-950 text-xs text-neutral-300 md:block">
    <div class="container-x flex h-9 items-center justify-between">
        <div class="flex items-center gap-5">
            <span class="inline-flex items-center gap-1.5"><x-icon name="map-pin" class="size-3.5 text-brand-400"/>{{ config('motoworld.location') }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="truck" class="size-3.5 text-brand-400"/>Nationwide home delivery</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="shield" class="size-3.5 text-brand-400"/>{{ config('motoworld.warranty_days') }}-day {{ config('motoworld.warranty_provider') }} warranty</span>
        </div>
        <div class="flex items-center gap-5">
            <span>VAT No: <span class="font-semibold text-white">{{ config('motoworld.vat_number') }}</span></span>
            <span class="h-3 w-px bg-white/20" aria-hidden="true"></span>
            <a href="mailto:{{ config('motoworld.email') }}" class="hover:text-white">{{ config('motoworld.email') }}</a>
        </div>
    </div>
</div>

<header x-data="{ open: false, scrolled: false }" @scroll.window.passive="scrolled = window.scrollY > 8"
        class="sticky top-0 z-40 border-b bg-white/55 backdrop-blur-2xl backdrop-saturate-150 transition duration-300" :class="scrolled ? 'border-white/70 bg-white/70 shadow-[0_10px_30px_-12px_rgb(13_13_13/.18)]' : 'border-transparent'">
    <div class="container-x flex h-20 items-center sm:h-24 justify-between gap-4">
        <a href="{{ route('home') }}" wire:navigate aria-label="Motoworld home"><x-logo class="h-16 sm:h-20"/></a>
        <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" @if ($active) aria-current="page" @endif @class(['relative px-3.5 py-2 text-sm transition after:absolute after:inset-x-3.5 after:-bottom-0.5 after:h-0.5 after:rounded-full after:bg-brand-500 after:transition-transform after:duration-300', 'font-bold text-ink-900 after:scale-x-100' => $active, 'font-medium text-neutral-600 after:scale-x-0 hover:text-ink-900 hover:after:scale-x-100' => ! $active])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="tel:{{ config('motoworld.phone_e164') }}" class="hidden items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-ink-900 hover:bg-neutral-100 sm:inline-flex">
                <span class="grid size-8 place-items-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="phone" class="size-4"/></span>
                {{ config('motoworld.phone_display') }}
            </a>
            <a href="{{ route('sell') }}" wire:navigate class="btn-primary btn-sm hidden sm:inline-flex">Get a valuation</a>
            <button type="button" @click="open = !open" class="grid size-10 place-items-center rounded-xl text-ink-900 hover:bg-neutral-100 lg:hidden" :aria-expanded="open" aria-label="Toggle menu">
                <x-icon name="menu" class="size-6" x-show="!open"/><x-icon name="x" class="size-6" x-show="open" x-cloak/>
            </button>
        </div>
    </div>
    <div x-show="open" x-collapse x-cloak class="border-t border-white/60 bg-white/80 backdrop-blur-2xl lg:hidden">
        <nav class="container-x flex flex-col gap-1 py-3">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" @click="open=false" @if ($active) aria-current="page" @endif @class(['rounded-lg px-3 py-3 text-base hover:bg-neutral-50', 'font-bold text-ink-900 underline decoration-brand-500 decoration-2 underline-offset-8' => $active, 'font-medium text-neutral-700' => ! $active])>{{ $label }}</a>
            @endforeach
            <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-dark mt-2"><x-icon name="phone" class="size-4"/>Call {{ config('motoworld.phone_display') }}</a>
            <p class="mt-3 px-3 text-xs text-neutral-500">VAT No: <span class="font-semibold text-neutral-700">{{ config('motoworld.vat_number') }}</span></p>
        </nav>
    </div>
</header>

<main id="main" class="flex-1">
    {{ $slot }}
</main>

@unless (request()->routeIs('sell'))
    <x-sell-cta/>
@endunless

<footer @class(['relative isolate overflow-hidden bg-ink-950 text-neutral-400', 'mt-20' => request()->routeIs('sell')])>
    <div class="container-x grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4" data-stagger>
        <div>
            <x-logo dark class="h-24"/>
            <p class="mt-4 max-w-xs text-sm leading-relaxed">An independent used car dealer in {{ config('motoworld.location') }}. Every car is inspected, HPI-checked and sold with a {{ config('motoworld.warranty_days') }}-day warranty.</p>
            <div class="mt-5 flex gap-2">
                @foreach (config('motoworld.social') as $network => $url)
                    @if ($url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="glass-dark grid size-10 place-items-center rounded-xl text-neutral-300 transition hover:border-brand-500/50 hover:bg-brand-500/80 hover:text-white" aria-label="{{ ucfirst($network) }}"><x-icon :name="$network" class="size-5"/></a>
                    @endif
                @endforeach
            </div>
        </div>
        <div>
            <h3 class="text-sm font-semibold tracking-wide text-white">Explore</h3>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a href="{{ route('home') }}#inventory" class="hover:text-white">Cars for sale</a></li>
                <li><a href="{{ route('sell') }}" wire:navigate class="hover:text-white">Sell your car</a></li>
                <li><a href="{{ route('gallery') }}" wire:navigate class="hover:text-white">Gallery</a></li>
                <li><a href="{{ route('about') }}" wire:navigate class="hover:text-white">About us</a></li>
                <li><a href="{{ route('contact') }}" wire:navigate class="hover:text-white">Contact</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-sm font-semibold tracking-wide text-white">Get in touch</h3>
            <ul class="mt-4 space-y-3 text-sm">
                <li><a href="tel:{{ config('motoworld.phone_e164') }}" class="inline-flex items-center gap-2 hover:text-white"><x-icon name="phone" class="size-4 text-brand-400"/>{{ config('motoworld.phone_display') }}</a></li>
                <li><a href="mailto:{{ config('motoworld.email') }}" class="inline-flex items-center gap-2 hover:text-white"><x-icon name="mail" class="size-4 text-brand-400"/>{{ config('motoworld.email') }}</a></li>
                <li class="inline-flex items-center gap-2"><x-icon name="map-pin" class="size-4 text-brand-400"/>{{ config('motoworld.location') }}</li>
            </ul>
        </div>
        <div>
            <h3 class="text-sm font-semibold tracking-wide text-white">Opening hours</h3>
            <dl class="mt-4 space-y-2 text-sm">
                @foreach (config('motoworld.opening_hours') as $day => $hours)
                    <div class="flex justify-between gap-4"><dt>{{ $day }}</dt><dd class="text-neutral-300">{{ $hours }}</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
    <div class="border-t border-white/5">
        <div class="container-x flex flex-col gap-2 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ date('Y') }} Motoworld. All rights reserved. VAT No. {{ config('motoworld.vat_number') }}</p>
            <div class="flex gap-4">
                <a href="{{ route('privacy') }}" wire:navigate class="hover:text-white">Privacy policy</a>
                <a href="{{ route('terms') }}" wire:navigate class="hover:text-white">Terms</a>
            </div>
        </div>
    </div>
</footer>

{{-- Mobile sticky call bar --}}
<div class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-2 gap-2 border-t border-white/60 bg-white/70 p-2 backdrop-blur-2xl sm:hidden">
    <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-dark py-2.5"><x-icon name="phone" class="size-4"/>Call</a>
    <a href="{{ route('sell') }}" wire:navigate class="btn-primary py-2.5">Sell your car</a>
</div>
<div class="h-16 sm:hidden"></div>

<x-whatsapp-button/>
<x-toasts/>
{{-- Always load Livewire + Alpine, including on plain pages (About, Gallery…) that have no Livewire component. --}}
@livewireScripts
</body>
</html>
