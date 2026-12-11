@props(['status', 'label' => null])
@php
$map = [
    // leads
    'new' => 'bg-brand-50 text-brand-700 ring-brand-200', 'contacted' => 'bg-neutral-100 text-ink-900 ring-neutral-300', 'closed' => 'bg-neutral-100 text-neutral-600 ring-neutral-200',
    'converted' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'offer_made' => 'bg-ink-900 text-white ring-ink-900', 'purchased' => 'bg-emerald-600 text-white ring-emerald-600', 'declined' => 'bg-neutral-100 text-neutral-500 ring-neutral-200',
    // stock
    'available' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'reserved' => 'bg-amber-50 text-amber-700 ring-amber-200', 'sold' => 'bg-ink-900 text-white ring-ink-900', 'draft' => 'bg-neutral-100 text-neutral-500 ring-neutral-200',
    // sales
    'confirmed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'completed' => 'bg-emerald-600 text-white ring-emerald-600', 'cancelled' => 'bg-neutral-100 text-neutral-500 ring-neutral-200',
    // payments
    'unpaid' => 'bg-brand-50 text-brand-700 ring-brand-200', 'part_paid' => 'bg-amber-50 text-amber-700 ring-amber-200', 'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'overdue' => 'bg-brand-500 text-white ring-brand-500',
    // vehicle requests
    'searching' => 'bg-sky-50 text-sky-700 ring-sky-200', 'matched' => 'bg-violet-50 text-violet-700 ring-violet-200',
    'normal' => 'bg-neutral-50 text-neutral-600 ring-neutral-200', 'high' => 'bg-amber-50 text-amber-700 ring-amber-200', 'urgent' => 'bg-brand-500 text-white ring-brand-500',
    // e-mail
    'sent' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'failed' => 'bg-brand-50 text-brand-700 ring-brand-200',
];
$labels = ['converted' => 'Sold', 'part_paid' => 'Part paid', 'offer_made' => 'Offer made'];
@endphp
<span {{ $attributes->merge(['class' => 'badge whitespace-nowrap ring-1 ring-inset '.($map[$status] ?? 'bg-neutral-100 text-neutral-600 ring-neutral-200')]) }}>{{ $label ?? ($labels[$status] ?? Str::headline($status)) }}</span>
