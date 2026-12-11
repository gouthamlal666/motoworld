@php use App\Support\Money; @endphp
<div class="space-y-8">
    <x-admin.page-header title="Business intelligence" subtitle="Customer demand, vehicle requests, stock and sales intelligence." icon="chart">
        <x-slot:actions>
            <div class="rounded-2xl border border-neutral-200 bg-white px-4 py-2"><p class="text-xs text-neutral-500">Selected period</p><p class="flex items-center gap-1.5 text-sm font-semibold text-ink-900"><x-icon name="calendar" class="size-4"/>{{ $range->label }}</p></div>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" @click="open = !open" class="btn-primary" :aria-expanded="open"><x-icon name="download" class="size-4"/>Download report<x-icon name="chevron-down" class="size-4"/></button>
                <div x-show="open" x-transition.origin.top.right x-cloak class="absolute right-0 z-30 mt-2 w-72 overflow-hidden rounded-2xl border border-neutral-200 bg-white p-1.5 shadow-xl">
                    @php $q = $period === 'this_month' ? [] : ['period' => $period]; @endphp
                    <a href="{{ route('admin.insights.report', $q) }}" target="_blank" class="flex gap-3 rounded-xl p-3 hover:bg-neutral-50"><x-icon name="printer" class="mt-0.5 size-5 text-brand-600"/><span><span class="block text-sm font-semibold text-ink-900">PDF report</span><span class="block text-xs text-neutral-500">Printable summary — use “Save as PDF”</span></span></a>
                    <a href="{{ route('admin.insights.export', $q) }}" class="flex gap-3 rounded-xl p-3 hover:bg-neutral-50"><x-icon name="document" class="mt-0.5 size-5 text-emerald-600"/><span><span class="block text-sm font-semibold text-ink-900">Spreadsheet (CSV)</span><span class="block text-xs text-neutral-500">All figures for Excel or Google Sheets</span></span></a>
                    <a href="{{ route('admin.sales.export', $period === 'all' ? [] : ['period' => $period]) }}" class="flex gap-3 rounded-xl p-3 hover:bg-neutral-50"><x-icon name="receipt" class="mt-0.5 size-5 text-sky-600"/><span><span class="block text-sm font-semibold text-ink-900">Sales list (CSV)</span><span class="block text-xs text-neutral-500">Every sale in {{ strtolower($range->label) }} with profit</span></span></a>
                </div>
            </div>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card flex flex-wrap items-end gap-3 p-5">
        <div class="min-w-56"><label class="label" for="period">Date range</label>
            <select id="period" wire:model.live="period" class="input">@foreach (\App\Support\DateRange::PRESETS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        </div>
        <button type="button" wire:click="$set('period', 'this_month')" class="btn-ghost"><x-icon name="refresh" class="size-4"/>Reset</button>
        <p class="ml-auto text-xs text-neutral-400">{{ $range->from->format('j M Y') }} – {{ $range->to->format('j M Y') }} · compared with the previous period of equal length</p>
    </div>

    {{-- Headline P&L --}}
    <section class="space-y-4">
        <h3 class="flex items-center gap-2 font-display text-lg font-bold text-ink-900"><x-icon name="pound" class="size-5 text-brand-500"/>Sales & profit</h3>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Revenue" :value="Money::gbp($sales['revenue'])" :change="$sales['revenue_change']" :sub="$sales['count'].' '.Str::plural('car', $sales['count']).' sold'" icon="receipt" tone="green" :href="route('admin.sales.index')"/>
            <x-admin.stat label="Gross profit" :value="Money::gbp($sales['gross_profit'])" :sub="$sales['margin'].'% margin · '.$sales['profit_coverage'].' sales costed'" icon="trend" :tone="$sales['gross_profit'] >= 0 ? 'green' : 'red'"/>
            <x-admin.stat label="Net profit" :value="Money::gbp($net)" :sub="'After '.Money::gbp($purchasing['overheads']).' overheads'" icon="banknotes" :tone="$net >= 0 ? 'green' : 'red'"/>
            <x-admin.stat label="Average sale" :value="Money::gbp(round($sales['average']))" :sub="'Avg profit '.Money::gbp(round($sales['avg_profit'])).' per car'" icon="car" tone="amber"/>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Days to sell" :value="$sales['avg_days_to_sell'] !== null ? $sales['avg_days_to_sell'].' days' : '—'" sub="Average stock turn" icon="clock" tone="blue"/>
            <x-admin.stat label="Finance penetration" :value="$sales['finance_penetration'].'%'" sub="Sales on finance" icon="bank" tone="violet" :href="route('admin.finance-providers')"/>
            <x-admin.stat label="Part exchanges" :value="$sales['part_exchanges']" sub="Taken in this period" icon="refresh" tone="neutral"/>
            <x-admin.stat label="Cars sold" :value="$sales['count']" :change="$sales['count_change']" sub="Confirmed & completed" icon="flag" tone="green"/>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="card p-6 xl:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h4 class="font-display font-bold text-ink-900">Revenue & gross profit — last 12 months</h4>
                    <div class="flex gap-4 text-xs text-neutral-500"><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-ink-700"></span>Revenue</span><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-emerald-500"></span>Gross profit</span></div>
                </div>
                <div class="mt-6 flex h-56 items-end gap-2" role="img" aria-label="Monthly revenue and profit, last 12 months">
                    @foreach ($trend as $m)
                        <div class="group relative flex h-full flex-1 flex-col justify-end">
                            <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 rounded-lg bg-ink-900 px-2.5 py-1.5 text-[11px] whitespace-nowrap text-white group-hover:block">{{ $m['month']->format('M Y') }} · {{ $m['count'] }} sold · {{ Money::gbp($m['revenue']) }} · profit {{ Money::gbp($m['profit']) }}</div>
                            <div class="relative w-full rounded-t-md bg-ink-700 transition group-hover:bg-ink-600" style="height: {{ max($m['revenue'] ? 2 : 0, $m['revenue'] / $trendMax * 100) }}%">
                                <div class="absolute inset-x-1 bottom-0 rounded-t bg-emerald-500" style="height: {{ $m['revenue'] > 0 ? max(0, min(100, $m['profit'] / $m['revenue'] * 100)) : 0 }}%"></div>
                            </div>
                            @if (! $m['revenue'])<div class="h-0.5 w-full rounded bg-neutral-200"></div>@endif
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex gap-2 text-[11px] text-neutral-400">@foreach ($trend as $m)<span class="flex-1 text-center">{{ $m['month']->format('M') }}</span>@endforeach</div>
            </div>

            <div class="card p-6">
                <h4 class="font-display font-bold text-ink-900">How customers paid</h4>
                <ul class="mt-4 space-y-3">
                    @foreach ($sales['by_payment'] as $row)
                        <li>
                            <div class="flex justify-between text-sm"><span class="font-medium text-ink-900">{{ $row['label'] }}</span><span class="text-neutral-500">{{ $row['count'] }} · {{ Money::gbp($row['value']) }}</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-sky-500" style="width: {{ $sales['count'] ? $row['count'] / $sales['count'] * 100 : 0 }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
                @if ($sales['by_provider']->isNotEmpty())
                    <h5 class="mt-6 text-xs font-semibold tracking-wider text-neutral-500 uppercase">Finance providers</h5>
                    <ul class="mt-2 divide-y divide-neutral-100 text-sm">
                        @foreach ($sales['by_provider'] as $p)<li class="flex justify-between py-2"><span class="text-ink-900">{{ $p['label'] }}</span><span class="text-neutral-500">{{ $p['count'] }} · {{ Money::gbp($p['value']) }}</span></li>@endforeach
                    </ul>
                @endif
            </div>
        </div>

        @if ($sales['best']->isNotEmpty())
            <div class="card overflow-hidden">
                <div class="border-b border-neutral-100 px-6 py-4"><h4 class="font-display font-bold text-ink-900">Most profitable sales</h4></div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($sales['best'] as $s)
                            <tr>
                                <td class="px-6 py-3"><a href="{{ route('admin.sales.edit', $s) }}" wire:navigate class="font-semibold text-ink-900 hover:text-brand-600">{{ $s->vehicle_description }}</a><p class="text-xs text-neutral-500">{{ $s->invoice_number }} · {{ $s->sale_date->format('j M') }}</p></td>
                                <td class="px-6 py-3 text-right text-neutral-600">{{ Money::gbp($s->total) }}</td>
                                <td class="px-6 py-3 text-right font-bold {{ $s->profit >= 0 ? 'text-emerald-700' : 'text-brand-600' }}">{{ Money::gbp($s->profit) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Vehicle requests --}}
    <section class="space-y-4">
        <div><h3 class="flex items-center gap-2 font-display text-lg font-bold text-ink-900"><x-icon name="clipboard" class="size-5 text-sky-600"/>Vehicle request overview</h3><p class="text-sm text-neutral-500">Request activity during {{ strtolower($range->label) }}</p></div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Total requests" :value="$requests['total']" sub="Customer interests received" icon="inbox" tone="blue" :href="route('admin.vehicle-requests', ['status' => 'all'])"/>
            <x-admin.stat label="New requests" :value="$requests['new']" sub="Requests awaiting processing" icon="bell" tone="blue"/>
            <x-admin.stat label="Active requests" :value="$requests['active']" sub="Currently being handled" icon="refresh" tone="amber"/>
            <x-admin.stat label="Matched requests" :value="$requests['matched']" :sub="$requests['match_rate'].'% match rate'" icon="check-circle" tone="green"/>
            <x-admin.stat label="Unmatched requests" :value="$requests['unmatched']" sub="Requests needing a vehicle" icon="search" :tone="$requests['unmatched'] ? 'red' : 'neutral'"/>
            <x-admin.stat label="Completed" :value="$requests['completed']" :sub="$requests['completion_rate'].'% completion rate'" icon="flag" tone="green"/>
            <x-admin.stat label="Cancelled" :value="$requests['cancelled']" :sub="$requests['cancellation_rate'].'% cancellation rate'" icon="ban" tone="neutral"/>
            <x-admin.stat label="Overdue follow-ups" :value="$requests['overdue']" sub="Customer follow-ups requiring attention" icon="clock" :tone="$requests['overdue'] ? 'red' : 'neutral'" :href="route('admin.vehicle-requests', ['status' => 'overdue'])"/>
        </div>
    </section>

    {{-- Demand & stock --}}
    <section class="grid gap-6 xl:grid-cols-2">
        <div class="card p-6">
            <h3 class="font-display font-bold text-ink-900">Demand vs stock</h3>
            <p class="text-xs text-neutral-500">Makes customers ask for (requests + enquiries) against what's available now. Big gaps = buy more.</p>
            <ul class="mt-5 space-y-3">
                @php $dMax = max(1, $demand->max('demand') ?? 1, $demand->max('stock') ?? 1); @endphp
                @forelse ($demand as $row)
                    <li class="grid grid-cols-[7rem_1fr_auto] items-center gap-3 text-sm">
                        <span class="truncate font-medium text-ink-900">{{ $row['make'] }}</span>
                        <div class="space-y-1">
                            <div class="h-2 rounded-full bg-brand-500" style="width: {{ $row['demand'] / $dMax * 100 }}%"></div>
                            <div class="h-2 rounded-full bg-neutral-300" style="width: {{ max(1, $row['stock'] / $dMax * 100) }}%"></div>
                        </div>
                        <span class="w-24 text-right text-xs text-neutral-500">{{ $row['demand'] }} wanted · {{ $row['stock'] }} in</span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-neutral-400">No demand signals in this period.</li>
                @endforelse
            </ul>
            <div class="mt-4 flex gap-4 text-xs text-neutral-500"><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand-500"></span>Demand</span><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-neutral-300"></span>In stock</span></div>
        </div>

        <div class="card p-6">
            <div class="flex items-start justify-between">
                <div><h3 class="font-display font-bold text-ink-900">Stock health</h3><p class="text-xs text-neutral-500">Live position · {{ $stock['available'] }} available · {{ Money::gbp($stock['value']) }} retail value</p></div>
                <a href="{{ route('admin.cars.index', ['sort' => 'oldest']) }}" wire:navigate class="text-sm font-semibold text-brand-600">Oldest first →</a>
            </div>
            <div class="mt-5 grid grid-cols-4 gap-3">
                @foreach ($stock['ageing'] as $bucket)
                    <div @class(['rounded-2xl p-4 text-center', 'bg-emerald-50' => $loop->index === 0, 'bg-amber-50' => $loop->index === 1, 'bg-orange-50' => $loop->index === 2, 'bg-brand-50' => $loop->index === 3])>
                        <p class="font-display text-2xl font-extrabold text-ink-900">{{ $bucket['count'] }}</p>
                        <p class="text-xs text-neutral-600">{{ $bucket['label'] }}</p>
                    </div>
                @endforeach
            </div>
            <dl class="mt-5 grid grid-cols-3 gap-3 text-center text-sm">
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Avg age</dt><dd class="font-bold text-ink-900">{{ $stock['avg_age'] }} days</dd></div>
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Reserved</dt><dd class="font-bold text-ink-900">{{ $stock['reserved'] }}</dd></div>
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Drafts in prep</dt><dd class="font-bold text-ink-900">{{ $stock['drafts'] }}</dd></div>
            </dl>
        </div>
    </section>

    {{-- Leads, purchasing --}}
    <section class="grid gap-6 xl:grid-cols-2">
        <div class="card p-6">
            <h3 class="font-display font-bold text-ink-900">Lead conversion</h3>
            <div class="mt-5 grid grid-cols-2 gap-4">
                @foreach ([['Buyer enquiries', $leads['enquiries'], $leads['enquiries_converted'], $leads['enquiry_conversion'], 'sold', route('admin.enquiries')], ['Seller enquiries', $leads['sellers'], $leads['sellers_purchased'], $leads['seller_conversion'], 'bought', route('admin.sellers')]] as [$label, $total, $won, $rate, $verb, $href])
                    <a href="{{ $href }}" wire:navigate class="rounded-2xl border border-neutral-200 p-4 hover:bg-neutral-50">
                        <p class="text-sm text-neutral-500">{{ $label }}</p>
                        <p class="font-display text-3xl font-extrabold text-ink-900">{{ $rate }}%</p>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $rate }}%"></div></div>
                        <p class="mt-2 text-xs text-neutral-500">{{ $won }} {{ $verb }} of {{ $total }} received</p>
                    </a>
                @endforeach
            </div>
            @if ($sales['top_makes']->isNotEmpty())
                <h4 class="mt-6 text-xs font-semibold tracking-wider text-neutral-500 uppercase">Best-selling makes</h4>
                <div class="mt-2 flex flex-wrap gap-2">@foreach ($sales['top_makes'] as $m)<span class="chip">{{ $m['label'] }} · {{ $m['count'] }}</span>@endforeach</div>
            @endif
        </div>

        <div class="card p-6">
            <div class="flex items-start justify-between"><h3 class="font-display font-bold text-ink-900">Purchasing & costs</h3><a href="{{ route('admin.purchasing.costs', ['period' => $this->period]) }}" wire:navigate class="text-sm font-semibold text-brand-600">Costs →</a></div>
            <dl class="mt-5 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Cars bought</dt><dd class="font-display text-xl font-bold text-ink-900">{{ $purchasing['purchases_count'] }} <span class="text-sm font-medium text-neutral-500">· {{ Money::gbp($purchasing['purchases_value']) }}</span></dd><dd class="text-xs text-neutral-400">{{ $purchasing['from_sellers'] }} via “Sell your car”</dd></div>
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Owed to sellers</dt><dd class="font-display text-xl font-bold {{ $purchasing['outstanding'] > 0 ? 'text-brand-600' : 'text-ink-900' }}">{{ Money::gbp($purchasing['outstanding']) }}</dd><dd class="text-xs text-neutral-400">{{ $purchasing['outstanding_count'] }} unpaid (all time)</dd></div>
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Reconditioning</dt><dd class="font-display text-xl font-bold text-ink-900">{{ Money::gbp($purchasing['reconditioning']) }}</dd></div>
                <div class="rounded-2xl border border-neutral-200 p-3"><dt class="text-xs text-neutral-500">Overheads</dt><dd class="font-display text-xl font-bold text-ink-900">{{ Money::gbp($purchasing['overheads']) }}</dd><dd class="text-xs text-neutral-400">VAT paid {{ Money::gbp($purchasing['costs_vat'], true) }}</dd></div>
            </dl>
            @if ($purchasing['by_category']->isNotEmpty())
                <ul class="mt-5 divide-y divide-neutral-100 text-sm">
                    @foreach ($purchasing['by_category']->take(6) as $c)<li class="flex justify-between py-2"><span class="text-ink-900">{{ $c['label'] }}</span><span class="text-neutral-600">{{ Money::gbp($c['value']) }}</span></li>@endforeach
                </ul>
            @endif
        </div>
    </section>
</div>
