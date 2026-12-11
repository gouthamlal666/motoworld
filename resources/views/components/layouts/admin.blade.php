@props(['title' => 'Dashboard'])
@php
    // Badge counts are cheap COUNT queries; cached briefly so every admin page load stays fast.
    $badges = cache()->remember('admin.nav.badges', 30, fn () => [
        'enquiries' => \App\Models\Enquiry::where('status', 'new')->count(),
        'sellers' => \App\Models\SellerSubmission::where('status', 'new')->count(),
        'requests' => \App\Models\VehicleRequest::overdue()->count(),
        'purchases' => \App\Models\PurchaseInvoice::where('payment_status', '!=', 'paid')->count(),
        'sales' => \App\Models\Sale::where('status', 'draft')->count(),
    ]);
    $groups = [
        '' => [
            ['Dashboard', 'admin.dashboard', 'home', null, null],
            ['Insights', 'admin.insights', 'chart', null, 'reports.view'],
        ],
        'Stock & sales' => [
            ['Cars', 'admin.cars.*', 'car', null, 'cars.view'],
            ['Sales', 'admin.sales.*', 'receipt', $badges['sales'], 'sales.view'],
            ['Finance providers', 'admin.finance-providers', 'bank', null, 'finance.manage'],
        ],
        'Customers' => [
            ['Buyer enquiries', 'admin.enquiries', 'inbox', $badges['enquiries'], 'enquiries.view'],
            ['Seller enquiries', 'admin.sellers', 'tag', $badges['sellers'], 'sellers.view'],
            ['Vehicle requests', 'admin.vehicle-requests', 'search', $badges['requests'], 'requests.view'],
            ['Reviews', 'admin.testimonials', 'star', null, 'reviews.manage'],
            ['Gallery', 'admin.gallery', 'photo', null, 'gallery.manage'],
        ],
        'Purchasing' => [
            ['Purchase invoices', 'admin.purchasing.invoices', 'document', $badges['purchases'], 'purchasing.view'],
            ['Business costs', 'admin.purchasing.costs', 'wrench', null, 'purchasing.view'],
            ['Suppliers', 'admin.purchasing.suppliers', 'building', null, 'purchasing.view'],
        ],
        'Settings' => [
            ['Staff', 'admin.staff', 'users', null, 'staff.manage'],
            ['Roles & permissions', 'admin.roles', 'shield', null, 'staff.manage'],
            ['Account', 'admin.account', 'cog', null, null],
        ],
    ];
    // Show only what the signed-in user's role allows (routes enforce the same rules server-side).
    $groups = collect($groups)->map(fn ($links) => array_values(array_filter($links, fn ($l) => ! $l[4] || auth()->user()->can($l[4]))))->filter()->all();
@endphp
<!DOCTYPE html>
<html lang="en-GB" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Motoworld Admin</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full" x-data="{ nav: false }">
<div class="min-h-full lg:pl-64">
    <div x-show="nav" x-transition.opacity class="fixed inset-0 z-40 bg-ink-950/60 lg:hidden" @click="nav=false" x-cloak></div>
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-ink-900 transition-transform lg:translate-x-0">
        <div class="flex h-24 items-center justify-center px-5 pt-2"><a href="{{ route('admin.dashboard') }}" wire:navigate><x-logo dark class="h-20"/></a></div>
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @foreach ($groups as $group => $links)
                <div class="space-y-0.5">
                    @if ($group)<p class="px-3 pb-1 text-[10px] font-semibold tracking-[.18em] text-neutral-500 uppercase">{{ $group }}</p>@endif
                    @foreach ($links as [$label, $route, $icon, $badge, $perm])
                        @php $active = request()->routeIs($route); @endphp
                        <a href="{{ route(str_replace('.*', '.index', $route)) }}" wire:navigate
                           @class(['group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition', 'bg-white/10 text-white' => $active, 'text-neutral-400 hover:bg-white/5 hover:text-white' => ! $active])>
                            <x-icon :name="$icon" @class(['size-5', 'text-brand-400' => $active])/>
                            <span class="flex-1">{{ $label }}</span>
                            @if ($badge)<span class="rounded-full bg-brand-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $badge }}</span>@endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="border-t border-white/5 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-neutral-400 hover:bg-white/5 hover:text-white"><x-icon name="external" class="size-5"/>View website</a>
        </div>
    </aside>

    <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-white/70 bg-white/60 px-4 backdrop-blur-2xl backdrop-saturate-150 sm:px-6 lg:px-8">
        <button type="button" @click="nav = true" class="grid size-10 place-items-center rounded-xl hover:bg-neutral-100 lg:hidden" aria-label="Open menu"><x-icon name="menu" class="size-6"/></button>
        <h1 class="flex-1 truncate font-display text-lg font-bold text-ink-900">{{ $title }}</h1>
        <div x-data="{ open: false }" class="relative">
            <button type="button" @click="open = !open" @click.outside="open = false" class="flex items-center gap-2 rounded-xl p-1.5 pr-3 hover:bg-neutral-100">
                <span class="grid size-8 place-items-center rounded-lg bg-brand-500 text-sm font-bold text-white">{{ Str::of(auth()->user()->name)->substr(0, 1) }}</span>
                <span class="hidden text-sm font-medium text-neutral-700 sm:block">{{ auth()->user()->name }}</span>
                <x-icon name="chevron-down" class="size-4 text-neutral-400"/>
            </button>
            <div x-show="open" x-transition x-cloak class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-neutral-200 bg-white py-1 shadow-xl">
                <div class="border-b border-neutral-100 px-4 py-3"><p class="text-sm font-semibold text-ink-900">{{ auth()->user()->name }}</p><p class="truncate text-xs text-neutral-500">{{ auth()->user()->email }}</p><p class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800"><x-icon name="shield" class="size-3"/>{{ auth()->user()->role->name }}</p></div>
                <a href="{{ route('admin.account') }}" wire:navigate class="flex items-center gap-2 px-4 py-2.5 text-sm text-neutral-700 hover:bg-neutral-50"><x-icon name="cog" class="size-4"/>Account settings</a>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="flex w-full items-center gap-2 px-4 py-2.5 text-sm text-brand-600 hover:bg-brand-50"><x-icon name="logout" class="size-4"/>Sign out</button></form>
            </div>
        </div>
    </header>

    <main class="p-4 sm:p-6 lg:p-8">{{ $slot }}</main>
</div>
<x-toasts/>
</body>
</html>
