<div class="space-y-6">
    <x-admin.page-header title="Buyer enquiries" subtitle="Manage customer interest in stock vehicles and confirmed sales." icon="inbox">
        <x-slot:actions><a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a></x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total enquiries" :value="$stats['total']" sub="Buyer submissions" icon="inbox" tone="blue"/>
        <x-admin.stat label="Reviewed" :value="$stats['reviewed']" sub="Checked by admin" icon="eye" tone="blue"/>
        <x-admin.stat label="Confirmed" :value="$stats['converted']" sub="Converted to sale" icon="check-circle" tone="green"/>
        <x-admin.stat label="Pending" :value="$stats['pending']" sub="Awaiting confirmation" icon="clock" tone="amber"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['' => 'All', 'pending' => 'Pending'] + \App\Models\Enquiry::STATUSES" :counts="$counts" :current="$status"/>
        <x-admin.search placeholder="Search customer, e-mail, phone, make or model…"/>
    </div>

    <div class="card overflow-hidden">
        <ul class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
            @forelse ($enquiries as $e)
                <li wire:key="e-{{ $e->id }}">
                    <button type="button" wire:click="select({{ $e->id }})" class="flex w-full items-center gap-4 px-5 py-4 text-left transition hover:bg-neutral-50 {{ $selectedId === $e->id ? 'bg-brand-50/50' : '' }}">
                        <span class="relative grid size-10 shrink-0 place-items-center rounded-full bg-neutral-100 font-bold text-neutral-600">{{ Str::of($e->name)->substr(0, 1) }}@if ($e->status === 'new')<span class="absolute -top-0.5 -right-0.5 size-3 rounded-full border-2 border-white bg-brand-500"></span>@endif</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm {{ $e->status === 'new' ? 'font-bold' : 'font-semibold' }} text-ink-900">{{ $e->name }} <span class="font-normal text-neutral-400">· {{ $e->phone }}</span></p>
                            <p class="truncate text-xs text-neutral-500">{{ $e->car?->full_title ?? 'General enquiry' }}@if ($e->finance_interest) · {{ $e->finance_interest }}@endif</p>
                        </div>
                        <div class="hidden text-right sm:block">@if ($e->reviewed_at)<x-status-badge status="searching" label="Reviewed" class="mr-1"/>@endif<x-status-badge :status="$e->status"/><p class="mt-1 text-xs text-neutral-400">{{ $e->created_at->format('j M, H:i') }}</p></div>
                        <x-icon name="chevron-right" class="size-4 text-neutral-300"/>
                    </button>
                </li>
            @empty
                <li class="px-5 py-16 text-center text-sm text-neutral-400">No enquiries found.</li>
            @endforelse
        </ul>
        @if ($enquiries->hasPages())<div class="border-t border-neutral-100 p-4">{{ $enquiries->links() }}</div>@endif
    </div>

    <x-admin.drawer show="$wire.selectedId" close="$wire.set('selectedId', null)">
        @if ($selected)
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
                <div><h2 class="font-display text-lg font-bold text-ink-900">{{ $selected->name }}</h2><p class="text-xs text-neutral-500">Received {{ $selected->created_at->format('j M Y, H:i') }} ({{ $selected->created_at->diffForHumans() }})</p></div>
                <button type="button" wire:click="$set('selectedId', null)" class="grid size-9 place-items-center rounded-lg hover:bg-neutral-100" aria-label="Close"><x-icon name="x" class="size-5"/></button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto p-6">
                <div class="grid grid-cols-2 gap-2">
                    <a href="tel:{{ $selected->phone }}" class="btn-dark"><x-icon name="phone" class="size-4"/>Call</a>
                    <a href="mailto:{{ $selected->email }}?subject={{ rawurlencode('Your enquiry'.($selected->car ? ' – '.$selected->car->full_title : '')) }}" class="btn-ghost"><x-icon name="mail" class="size-4"/>Email</a>
                </div>
                @if ($selected->sale)
                    <a href="{{ route('admin.sales.edit', $selected->sale) }}" wire:navigate class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm hover:bg-emerald-100/60">
                        <x-icon name="receipt" class="size-6 text-emerald-700"/>
                        <div class="flex-1"><p class="font-semibold text-ink-900">Sale {{ $selected->sale->invoice_number }}</p><p class="text-xs text-emerald-800">{{ \App\Support\Money::gbp($selected->sale->total) }} · {{ $selected->sale->sale_date->format('j M Y') }}</p></div>
                        <x-status-badge :status="$selected->sale->status"/>
                    </a>
                @elseif ($selected->status !== 'closed')
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('admin.sales.create', ['enquiry' => $selected->id]) }}" wire:navigate class="btn-primary btn-sm"><x-icon name="receipt" class="size-4"/>Convert to sale</a>
                        @if (! $selected->reviewed_at)<button type="button" wire:click="markReviewed" class="btn-ghost btn-sm"><x-icon name="eye" class="size-4"/>Mark reviewed</button>@else<p class="flex items-center justify-center gap-1 text-xs text-neutral-500"><x-icon name="eye" class="size-4"/>Reviewed {{ $selected->reviewed_at->format('j M') }}{{ $selected->reviewer ? ' · '.$selected->reviewer->name : '' }}</p>@endif
                    </div>
                @endif
                <div>
                    <p class="label">Status</p>
                    <div class="grid grid-cols-4 gap-1 rounded-xl bg-neutral-100 p-1">
                        @foreach (\App\Models\Enquiry::STATUSES as $k => $l)
                            <button type="button" wire:click="setStatus('{{ $k }}')" @class(['rounded-lg py-2 text-sm font-semibold transition', 'bg-white text-ink-900 shadow-sm' => $selected->status === $k, 'text-neutral-500 hover:text-ink-900' => $selected->status !== $k])>{{ $l }}</button>
                        @endforeach
                    </div>
                </div>
                @if ($selected->car)
                    <a href="{{ route('admin.cars.edit', $selected->car) }}" wire:navigate class="flex items-center gap-3 rounded-2xl border border-neutral-200 p-3 hover:bg-neutral-50">
                        <img src="{{ $selected->car->cover_thumb_url }}" class="size-14 rounded-lg object-cover" alt="">
                        <div><p class="text-sm font-semibold text-ink-900">{{ $selected->car->full_title }}</p><p class="text-xs text-neutral-500">{{ $selected->car->price_formatted }} · <x-status-badge :status="$selected->car->status"/></p></div>
                    </a>
                @endif
                <dl class="divide-y divide-neutral-100 rounded-2xl border border-neutral-200 text-sm">
                    @foreach (['Email' => $selected->email, 'Phone' => $selected->phone, 'Best time to call' => $selected->preferred_call_time, 'Finance' => $selected->finance_interest, 'Address' => collect([$selected->address_line1, $selected->address_line2, $selected->town, $selected->county, $selected->postcode])->filter()->join(', ')] as $k => $v)
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium break-all text-ink-900">{{ $v ?: '—' }}</dd></div>
                    @endforeach
                </dl>
                @if ($selected->message)
                    <div><p class="label">Message</p><div class="rounded-2xl bg-neutral-50 p-4 text-sm whitespace-pre-line text-neutral-700">{{ $selected->message }}</div></div>
                @endif
                <x-admin.email-log :emails="$selected->emails"/>
                <div>
                    <label class="label" for="notes">Internal notes</label>
                    <textarea id="notes" wire:model="notes" rows="4" class="input" placeholder="Call notes, follow-ups…"></textarea>
                    <button type="button" wire:click="saveNotes" class="btn-dark btn-sm mt-2">Save notes</button>
                </div>
            </div>
            <div class="border-t border-neutral-100 p-4">
                <button type="button" wire:click="delete" wire:confirm="Permanently delete this enquiry? This cannot be undone." class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700"><x-icon name="trash" class="size-4"/>Delete enquiry</button>
            </div>
        @endif
    </x-admin.drawer>
</div>
