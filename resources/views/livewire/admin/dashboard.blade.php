@php use App\Support\Money; @endphp
<div class="space-y-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon name="gauge" class="size-6"/></span>
            <div>
                <h2 class="font-display text-2xl font-bold text-ink-900">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ Str::before(auth()->user()->name, ' ') }}</h2>
                <p class="mt-0.5 text-sm text-neutral-500">{{ now()->format('l j F Y') }} · Manage inventory, enquiries, sales and dealership operations.</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('sales.manage')<a href="{{ route('admin.sales.create') }}" wire:navigate class="btn-ghost"><x-icon name="receipt" class="size-4"/>Record sale</a>@endcan
            @can('cars.manage')<a href="{{ route('admin.cars.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="size-4"/>Add vehicle</a>@endcan
        </div>
    </div>

    {{-- Stock KPIs --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total vehicles" :value="number_format($stock['total'])" sub="Inventory records" icon="car" tone="blue" :href="route('admin.cars.index')"/>
        <x-admin.stat label="Available" :value="number_format($stock['available'])" :sub="'Ready for sale · '.$stock['reserved'].' reserved'" icon="check-circle" tone="green" :href="route('admin.cars.index', ['status' => 'available'])"/>
        <x-admin.stat label="Not available" :value="number_format($stock['unavailable'])" :sub="$stock['sold'].' sold · reserved or in prep'" icon="ban" :href="route('admin.cars.index', ['status' => 'sold'])"/>
        <x-admin.stat label="Inventory value" :value="Money::gbp($stock['value'])" sub="Available stock value" icon="pound" tone="amber"/>
    </div>

    @if (auth()->user()->can('reports.view'))
    {{-- This month --}}
    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 px-6 py-4">
            <h3 class="flex items-center gap-2 font-display font-bold text-ink-900"><x-icon name="calendar" class="size-5 text-brand-500"/>{{ now()->format('F') }} so far</h3>
            <a href="{{ route('admin.insights') }}" wire:navigate class="text-sm font-semibold text-brand-600">Full insights →</a>
        </div>
        <dl class="grid divide-y divide-neutral-100 sm:grid-cols-2 sm:divide-y-0 xl:grid-cols-4 xl:divide-x">
            @foreach ([
                ['Cars sold', $month['count'], $month['count_change'], 'vs last month'],
                ['Revenue', Money::gbp($month['revenue']), $month['revenue_change'], 'Avg '.Money::gbp(round($month['average']))],
                ['Gross profit', Money::gbp($month['gross_profit']), null, $month['margin'].'% margin'],
                ['Net profit', Money::gbp($monthNet), null, 'After overheads'],
            ] as [$label, $value, $change, $sub])
                <div class="px-6 py-5">
                    <dt class="text-sm text-neutral-500">{{ $label }}</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold text-ink-900">{{ $value }}</dd>
                    <dd class="mt-1 flex items-center gap-2 text-xs text-neutral-400">
                        @if ($change !== null)<span @class(['inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-semibold', 'bg-emerald-50 text-emerald-700' => $change >= 0, 'bg-brand-50 text-brand-700' => $change < 0])><x-icon :name="$change >= 0 ? 'trend' : 'trend-down'" class="size-3"/>{{ $change > 0 ? '+' : '' }}{{ $change }}%</span>@endif
                        {{ $sub }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    @endif
    {{-- Needs attention --}}
    @if ($attention->isNotEmpty())
        <div class="card p-6">
            <h3 class="flex items-center gap-2 font-display font-bold text-ink-900"><x-icon name="bell" class="size-5 text-brand-500"/>Needs attention</h3>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($attention as [$label, $count, $icon, $href, $hint])
                    <a href="{{ $href }}" wire:navigate class="group flex items-center gap-3 rounded-2xl border border-neutral-200 bg-white/60 p-3 transition hover:border-brand-200 hover:bg-brand-50/40">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-5"/></span>
                        <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-ink-900">{{ $label }}</p><p class="truncate text-xs text-neutral-500">{{ $hint }}</p></div>
                        <span class="rounded-full bg-ink-900 px-2.5 py-0.5 text-sm font-bold text-white">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Quick access --}}
    @if ($quick->isNotEmpty())
    <section class="card overflow-hidden">
        <h3 class="flex items-center gap-2 border-b border-neutral-100 px-6 py-4 font-display text-lg font-bold text-ink-900"><x-icon name="grid" class="size-5 text-sky-600"/>Quick access</h3>
        <div class="grid gap-4 p-6 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($quick as [$label, $sub, $icon, $href, $badge, $tone])
                <a href="{{ $href }}" wire:navigate class="group flex items-center gap-4 rounded-2xl border border-neutral-200 bg-white/60 p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" class="size-6"/></span>
                    <div class="min-w-0 flex-1"><p class="font-semibold text-ink-900">{{ $label }}</p><p class="text-sm text-neutral-500">{{ $sub }}</p></div>
                    @if ($badge)<span class="shrink-0 text-xs font-semibold text-neutral-500">{{ $badge }}</span>@endif
                </a>
            @endforeach
        </div>
    </section>
    @endif

    @if ($purchasing)
    {{-- Purchasing --}}
    <section class="card overflow-hidden">
        <div class="border-b border-neutral-100 px-6 py-4">
            <h3 class="flex items-center gap-2 font-display text-lg font-bold text-ink-900"><x-icon name="briefcase" class="size-5 text-sky-600"/>Purchasing</h3>
            <p class="text-sm text-neutral-500">Manage suppliers, purchase invoices and business costs.</p>
        </div>
        <div class="grid gap-4 p-6 md:grid-cols-3">
            @foreach ($purchasing as [$label, $sub, $icon, $href, $badge])
                <a href="{{ $href }}" wire:navigate class="group flex items-center gap-4 rounded-2xl border border-neutral-200 bg-white/60 p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-neutral-100 text-ink-900"><x-icon :name="$icon" class="size-6"/></span>
                    <div class="min-w-0 flex-1"><p class="font-semibold text-ink-900">{{ $label }}</p><p class="text-sm text-neutral-500">{{ $sub }}</p><p class="mt-1 text-xs font-semibold text-brand-600">{{ $badge }}</p></div>
                    <x-icon name="chevron-right" class="size-4 text-neutral-300 transition group-hover:translate-x-0.5"/>
                </a>
            @endforeach
        </div>
    </section>

    @endif
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card p-6 xl:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-display font-bold text-ink-900">Leads — last 30 days</h3>
                <div class="flex gap-4 text-xs text-neutral-500">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand-500"></span>Buyer enquiries ({{ $chart->sum('enquiries') }})</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-ink-700"></span>Seller enquiries ({{ $chart->sum('sellers') }})</span>
                </div>
            </div>
            <div class="mt-6 flex h-48 items-end gap-1" role="img" aria-label="Bar chart of daily leads over the last 30 days">
                @foreach ($chart as $day)
                    <div class="group relative flex h-full flex-1 flex-col justify-end">
                        <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 rounded-lg bg-ink-900 px-2.5 py-1.5 text-[11px] whitespace-nowrap text-white group-hover:block">{{ $day['date']->format('j M') }} · {{ $day['enquiries'] }} buyer · {{ $day['sellers'] }} seller</div>
                        <div class="w-full rounded-t-sm bg-ink-700 transition group-hover:opacity-80" style="height: {{ $day['sellers'] / $chartMax * 100 }}%"></div>
                        <div class="w-full bg-brand-500 transition group-hover:opacity-80 {{ $day['sellers'] ? '' : 'rounded-t-sm' }}" style="height: {{ $day['enquiries'] / $chartMax * 100 }}%"></div>
                        @if ($day['enquiries'] + $day['sellers'] === 0)<div class="h-0.5 w-full rounded bg-neutral-200"></div>@endif
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-[11px] text-neutral-400"><span>{{ $chart->first()['date']->format('j M') }}</span><span>Today</span></div>
        </div>

        <div class="card p-6">
            <h3 class="font-display font-bold text-ink-900">Most viewed cars</h3>
            <ul class="mt-4 divide-y divide-neutral-100">
                @forelse ($topCars as $car)
                    <li class="flex items-center gap-3 py-3">
                        <img src="{{ $car->cover_thumb_url }}" alt="" class="size-12 rounded-lg bg-neutral-100 object-cover">
                        <div class="min-w-0 flex-1"><a href="{{ route('admin.cars.edit', $car) }}" wire:navigate class="block truncate text-sm font-semibold text-ink-900 hover:text-brand-600">{{ $car->year }} {{ $car->title }}</a><p class="text-xs text-neutral-500">{{ $car->price_formatted }} · {{ $car->enquiries_count }} {{ Str::plural('enquiry', $car->enquiries_count) }}</p></div>
                        <span class="inline-flex items-center gap-1 text-xs text-neutral-500"><x-icon name="eye" class="size-3.5"/>{{ number_format($car->views) }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-neutral-400">No cars yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        @can('sales.view')
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4"><h3 class="font-display font-bold text-ink-900">Latest sales</h3><a href="{{ route('admin.sales.index') }}" wire:navigate class="text-sm font-semibold text-brand-600">View all</a></div>
            <ul class="divide-y divide-neutral-100">
                @forelse ($recentSales as $s)
                    <li>
                        <a href="{{ route('admin.sales.edit', $s) }}" wire:navigate class="flex items-center gap-4 px-6 py-3.5 hover:bg-neutral-50">
                            @if ($s->car?->cover_url)<img src="{{ $s->car->cover_thumb_url }}" alt="" class="size-10 shrink-0 rounded-lg object-cover">@else<span class="grid size-10 shrink-0 place-items-center rounded-lg bg-neutral-100"><x-icon name="car" class="size-5 text-neutral-400"/></span>@endif
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-ink-900">{{ $s->vehicle_description }}</p><p class="truncate text-xs text-neutral-500">{{ $s->invoice_number }} · {{ $s->customer_name }}</p></div>
                            <div class="text-right"><p class="text-sm font-bold text-ink-900">{{ Money::gbp($s->total) }}</p><x-status-badge :status="$s->status"/></div>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-neutral-400">No sales yet.</li>
                @endforelse
            </ul>
        </div>
        @endcan
        @can('enquiries.view')
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4"><h3 class="font-display font-bold text-ink-900">Latest buyer enquiries</h3><a href="{{ route('admin.enquiries') }}" wire:navigate class="text-sm font-semibold text-brand-600">View all</a></div>
            <ul class="divide-y divide-neutral-100">
                @forelse ($recentEnquiries as $e)
                    <li>
                        <a href="{{ route('admin.enquiries', ['id' => $e->id]) }}" wire:navigate class="flex items-center gap-4 px-6 py-3.5 hover:bg-neutral-50">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-neutral-100 text-sm font-bold text-neutral-600">{{ Str::of($e->name)->substr(0, 1) }}</span>
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-ink-900">{{ $e->name }}</p><p class="truncate text-xs text-neutral-500">{{ $e->car?->full_title ?? 'General enquiry' }}</p></div>
                            <div class="text-right"><x-status-badge :status="$e->status"/><p class="mt-1 text-[11px] text-neutral-400">{{ $e->created_at->diffForHumans(short: true) }}</p></div>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-neutral-400">No enquiries yet.</li>
                @endforelse
            </ul>
        </div>
        @endcan
        @can('sellers.view')
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4"><h3 class="font-display font-bold text-ink-900">Latest seller enquiries</h3><a href="{{ route('admin.sellers') }}" wire:navigate class="text-sm font-semibold text-brand-600">View all</a></div>
            <ul class="divide-y divide-neutral-100">
                @forelse ($recentSellers as $s)
                    <li>
                        <a href="{{ route('admin.sellers', ['id' => $s->id]) }}" wire:navigate class="flex items-center gap-4 px-6 py-3.5 hover:bg-neutral-50">
                            <span class="shrink-0 rounded-md border border-ink-900 bg-amber-300 px-2 py-0.5 font-display text-xs font-extrabold tracking-wider text-ink-900">{{ $s->registration }}</span>
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-ink-900">{{ $s->year }} {{ $s->make }} {{ $s->model }}</p><p class="truncate text-xs text-neutral-500">{{ $s->name }} · {{ number_format($s->mileage) }} mi</p></div>
                            <div class="text-right"><x-status-badge :status="$s->status"/><p class="mt-1 text-[11px] text-neutral-400">{{ $s->created_at->diffForHumans(short: true) }}</p></div>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-neutral-400">No seller enquiries yet.</li>
                @endforelse
            </ul>
        </div>
        @endcan
    </div>
</div>
