@php use App\Support\Money; @endphp
<div class="space-y-6">
    <x-admin.page-header title="Sales" subtitle="View and manage completed and active vehicle sales and invoices." icon="receipt">
        <x-slot:actions>
            <a href="{{ $exportUrl }}" class="btn-ghost" title="Download the sales shown below as a spreadsheet (CSV)"><x-icon name="download" class="size-4"/>Download report</a>
            @can('sales.manage')<a href="{{ route('admin.sales.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="size-4"/>New sale</a>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total sales" :value="number_format($stats['count'])" :sub="$stats['month'].' this month'" icon="car" tone="blue"/>
        <x-admin.stat label="Total sales value" :value="Money::gbp($stats['value'])" sub="Confirmed & completed" icon="pound" tone="green"/>
        <x-admin.stat label="Average sale value" :value="Money::gbp(round($stats['average']))" sub="Per vehicle" icon="trend" tone="amber"/>
        <x-admin.stat label="Balances outstanding" :value="Money::gbp($stats['outstanding'])" :sub="$stats['outstanding_count'].' '.Str::plural('sale', $stats['outstanding_count']).' awaiting payment'" icon="clock" :tone="$stats['outstanding'] > 0 ? 'red' : 'neutral'"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['' => 'All'] + \App\Models\Sale::STATUSES" :counts="$counts" :current="$status"/>
        <select wire:model.live="period" class="input w-auto" aria-label="Sale date">@foreach (\App\Support\DateRange::PRESETS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <select wire:model.live="payment" class="input w-auto" aria-label="Payment method">
            <option value="">All payment types</option>
            @foreach (\App\Models\Sale::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
        </select>
        <x-admin.search placeholder="Search invoice, customer, registration, VIN, make or model…"/>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
            <div><h3 class="font-display font-bold text-ink-900">Sales history</h3><p class="text-xs text-neutral-500">Browse and manage your vehicle sales records.</p></div>
            <div class="flex items-center gap-2"><span class="chip">{{ $sales->total() }} {{ Str::plural('sale', $sales->total()) }}</span><a href="{{ $exportUrl }}" class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50"><x-icon name="download" class="size-3.5"/>CSV</a></div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                    <tr><th class="px-5 py-3">Invoice</th><th class="px-5 py-3">Vehicle</th><th class="hidden px-5 py-3 md:table-cell">Customer</th><th class="hidden px-5 py-3 lg:table-cell">Sale date</th><th class="hidden px-5 py-3 xl:table-cell">Payment</th><th class="px-5 py-3 text-right">Amount</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                    @forelse ($sales as $sale)
                        <tr wire:key="sale-{{ $sale->id }}" class="hover:bg-neutral-50/70">
                            <td class="px-5 py-4"><p class="flex items-center gap-1.5 font-display font-bold text-ink-900"><x-icon name="document" class="size-4 text-neutral-400"/>{{ $sale->invoice_number }}</p><p class="text-xs text-neutral-500">Sale ID #{{ $sale->id }}</p></td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($sale->car?->cover_url)<img src="{{ $sale->car->cover_thumb_url }}" alt="" class="h-11 w-16 shrink-0 rounded-lg object-cover">@else<span class="grid h-11 w-16 shrink-0 place-items-center rounded-lg bg-neutral-100 text-neutral-400"><x-icon name="car" class="size-5"/></span>@endif
                                    <div class="min-w-0"><p class="max-w-52 truncate font-semibold text-ink-900">{{ $sale->vehicle_description }}</p><p class="text-xs text-neutral-500">{{ $sale->registration ?: 'No reg' }}</p></div>
                                </div>
                            </td>
                            <td class="hidden px-5 py-4 md:table-cell"><p class="font-medium text-ink-900">{{ $sale->customer_name }}</p><p class="max-w-48 truncate text-xs text-neutral-500">{{ $sale->customer_email ?: $sale->customer_phone }}</p></td>
                            <td class="hidden px-5 py-4 whitespace-nowrap lg:table-cell"><p class="text-ink-900">{{ $sale->sale_date->format('d M Y') }}</p><p class="text-xs text-neutral-400">{{ $sale->created_at->format('H:i') }}</p></td>
                            <td class="hidden px-5 py-4 xl:table-cell"><span class="chip">{{ \App\Models\Sale::PAYMENT_METHODS[$sale->payment_method] ?? $sale->payment_method }}</span>@if ($sale->financeProvider)<p class="mt-1 text-xs text-neutral-400">{{ $sale->financeProvider->name }}</p>@endif</td>
                            <td class="px-5 py-4 text-right whitespace-nowrap"><p class="font-display font-bold text-ink-900">{{ Money::gbp($sale->total) }}</p>@if ($sale->status !== 'cancelled' && $sale->balance_due > 0)<p class="text-xs font-medium text-brand-600">{{ Money::gbp($sale->balance_due) }} due</p>@endif</td>
                            <td class="px-5 py-4"><x-status-badge :status="$sale->status"/></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('admin.sales.invoice', $sale) }}" target="_blank" class="grid size-9 place-items-center rounded-lg border border-sky-200 text-sky-600 hover:bg-sky-50" title="View invoice" aria-label="View invoice"><x-icon name="eye" class="size-4"/></a>
                                    @can('sales.manage')<a href="{{ route('admin.sales.edit', $sale) }}" wire:navigate class="grid size-9 place-items-center rounded-lg border border-neutral-200 text-neutral-600 hover:bg-neutral-100" title="Edit sale" aria-label="Edit sale"><x-icon name="pencil" class="size-4"/></a>@endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-16 text-center text-neutral-400">No sales found. <a href="{{ route('admin.sales.create') }}" wire:navigate class="font-semibold text-brand-600">Record a sale</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sales->hasPages())<div class="border-t border-neutral-100 p-4">{{ $sales->links() }}</div>@endif
    </div>
</div>
