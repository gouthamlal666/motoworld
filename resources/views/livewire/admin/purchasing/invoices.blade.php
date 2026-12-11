@php use App\Support\Money; $gbp = fn ($v) => '£'.number_format((float) $v, 2); @endphp
<div class="space-y-6">
    <x-admin.page-header title="Purchase invoices" subtitle="Vehicles bought from private sellers, trade and auctions — and what we still owe." icon="document">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            @can('purchasing.manage')<button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>New purchase</button>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Purchase invoices" :value="number_format($stats['count'])" sub="All time" icon="document" tone="blue"/>
        <x-admin.stat label="Total purchased" :value="Money::gbp($stats['value'])" sub="Stock bought" icon="cart" tone="violet"/>
        <x-admin.stat label="This month" :value="Money::gbp($stats['month'])" :sub="now()->format('F Y')" icon="calendar" tone="amber"/>
        <x-admin.stat label="Outstanding to pay" :value="Money::gbp($stats['outstanding'])" :sub="$stats['unpaid'].' unpaid '.Str::plural('invoice', $stats['unpaid'])" icon="clock" :tone="$stats['outstanding'] > 0 ? 'red' : 'green'"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['' => 'All', 'unpaid' => 'Unpaid', 'part_paid' => 'Part paid', 'paid' => 'Paid', 'overdue' => 'Overdue']" :counts="$counts->all() + ['' => $stats['count']]" :current="$status"/>
        <x-admin.search placeholder="Search reference, seller, supplier ref, registration…"/>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                    <tr><th class="px-5 py-3">Reference</th><th class="px-5 py-3">Vehicle</th><th class="hidden px-5 py-3 md:table-cell">Bought from</th><th class="hidden px-5 py-3 lg:table-cell">Date</th><th class="px-5 py-3 text-right">Amount</th><th class="px-5 py-3">Payment</th></tr>
                </thead>
                <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                    @forelse ($invoices as $inv)
                        <tr wire:key="pi-{{ $inv->id }}" wire:click="$set('selectedId', {{ $inv->id }})" class="cursor-pointer hover:bg-neutral-50 {{ $selectedId === $inv->id ? 'bg-brand-50/50' : '' }}">
                            <td class="px-5 py-4"><p class="font-display font-bold text-ink-900">{{ $inv->reference }}</p>@if ($inv->supplier_reference)<p class="text-xs text-neutral-500">Ref {{ $inv->supplier_reference }}</p>@endif</td>
                            <td class="px-5 py-4"><div class="flex items-center gap-3">@if ($inv->registration)<span class="shrink-0 rounded-md border border-ink-900 bg-amber-300 px-2 py-0.5 font-display text-xs font-extrabold tracking-wider text-ink-900">{{ $inv->registration }}</span>@endif<p class="font-semibold text-ink-900">{{ $inv->vehicle_description }}</p></div></td>
                            <td class="hidden px-5 py-4 md:table-cell"><p class="font-medium text-ink-900">{{ $inv->supplier?->name ?? $inv->seller_name }}</p><p class="text-xs text-neutral-500">{{ $inv->supplier ? \App\Models\Supplier::TYPES[$inv->supplier->type] ?? '' : ($inv->seller_submission_id ? 'Private seller · website' : 'Private seller') }}</p></td>
                            <td class="hidden px-5 py-4 whitespace-nowrap lg:table-cell">{{ $inv->purchase_date->format('d M Y') }}</td>
                            <td class="px-5 py-4 text-right font-display font-bold whitespace-nowrap text-ink-900">{{ Money::gbp($inv->amount) }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$inv->is_overdue ? 'overdue' : $inv->payment_status"/></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-16 text-center text-neutral-400">No purchase invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())<div class="border-t border-neutral-100 p-4">{{ $invoices->links() }}</div>@endif
    </div>

    {{-- Detail drawer --}}
    <x-admin.drawer show="$wire.selectedId" close="$wire.set('selectedId', null)">
        @if ($selected)
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
                <div><p class="text-xs text-neutral-500">Purchase invoice</p><h2 class="font-display text-lg font-bold text-ink-900">{{ $selected->reference }}</h2></div>
                <button type="button" wire:click="$set('selectedId', null)" class="grid size-9 place-items-center rounded-lg hover:bg-neutral-100" aria-label="Close"><x-icon name="x" class="size-5"/></button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto p-6">
                <div class="grid grid-cols-3 gap-2">
                    <a href="{{ route('admin.purchasing.print', $selected) }}" target="_blank" class="btn-ghost btn-sm"><x-icon name="printer" class="size-4"/>Print</a>
                    <button type="button" wire:click="edit({{ $selected->id }})" class="btn-ghost btn-sm"><x-icon name="pencil" class="size-4"/>Edit</button>
                    <button type="button" wire:click="emailSeller" wire:confirm="E-mail this purchase invoice to {{ $selected->seller_email ?: 'the seller' }}?" @disabled(! $selected->seller_email) class="btn-dark btn-sm"><x-icon name="send" class="size-4"/>E-mail</button>
                </div>

                <div class="rounded-2xl border border-neutral-200 p-4">
                    <div class="flex items-center justify-between"><p class="text-sm text-neutral-500">Payable to seller</p><x-status-badge :status="$selected->is_overdue ? 'overdue' : $selected->payment_status"/></div>
                    <p class="font-display text-3xl font-extrabold text-ink-900">{{ $gbp($selected->net_to_seller) }}</p>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $selected->amount > 0 ? min(100, $selected->amount_paid / $selected->amount * 100) : 0 }}%"></div></div>
                    <p class="mt-1.5 text-xs text-neutral-500">{{ $gbp($selected->amount_paid) }} of {{ $gbp($selected->amount) }} paid{{ (float) $selected->finance_settlement > 0 ? ' · incl. '.$gbp($selected->finance_settlement).' finance settlement' : '' }}{{ $selected->due_on ? ' · due '.$selected->due_on->format('j M Y') : '' }}</p>
                    @if ($selected->payment_status !== 'paid')
                        <div class="mt-4 flex gap-2">
                            <input type="number" step="0.01" wire:model="payAmount" placeholder="£ {{ number_format($selected->balance, 2) }}" class="input @error('payAmount') input-error @enderror" aria-label="Payment amount">
                            <input wire:model="payReference" placeholder="Bank ref" class="input" aria-label="Payment reference">
                            <button type="button" wire:click="recordPayment" class="btn-dark btn-sm shrink-0">Pay</button>
                        </div>
                        @error('payAmount')<p class="mt-1 text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                        <button type="button" wire:click="$set('payAmount', '{{ $selected->balance }}')" class="mt-1 text-xs font-semibold text-brand-600">Fill full balance</button>
                    @endif
                </div>

                @if ($selected->car)
                    <a href="{{ route('admin.cars.edit', $selected->car) }}" wire:navigate class="flex items-center gap-3 rounded-2xl border border-neutral-200 p-3 hover:bg-neutral-50">
                        @if ($selected->car->cover_url)<img src="{{ $selected->car->cover_thumb_url }}" class="size-14 rounded-lg object-cover" alt="">@else<span class="grid size-14 place-items-center rounded-lg bg-neutral-100"><x-icon name="car" class="size-6 text-neutral-400"/></span>@endif
                        <div class="flex-1"><p class="text-sm font-semibold text-ink-900">{{ $selected->car->full_title }}</p><p class="text-xs text-neutral-500">Stock record · <x-status-badge :status="$selected->car->status"/></p></div>
                        <x-icon name="chevron-right" class="size-4 text-neutral-300"/>
                    </a>
                @endif

                <dl class="divide-y divide-neutral-100 rounded-2xl border border-neutral-200 text-sm">
                    @foreach ([
                        'Seller' => $selected->supplier?->name ?? $selected->seller_name,
                        'Contact' => collect([$selected->seller_phone, $selected->seller_email])->filter()->join(' · '),
                        'Address' => $selected->seller_address,
                        'Vehicle' => $selected->vehicle_description,
                        'Registration' => $selected->registration,
                        'VIN' => $selected->vin,
                        'Mileage' => $selected->mileage ? number_format($selected->mileage).' mi' : null,
                        'Purchase date' => $selected->purchase_date->format('j M Y'),
                        'VAT (reclaimable)' => (float) $selected->vat_amount > 0 ? $gbp($selected->vat_amount) : null,
                        'Method' => \App\Models\PurchaseInvoice::PAYMENT_METHODS[$selected->payment_method] ?? $selected->payment_method,
                        'Payment ref' => $selected->payment_reference,
                        'Supplier ref' => $selected->supplier_reference,
                        'Created by' => $selected->creator?->name,
                    ] as $k => $v)
                        @if ($v)<div class="flex justify-between gap-4 px-4 py-2.5"><dt class="shrink-0 text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium break-all text-ink-900">{{ $v }}</dd></div>@endif
                    @endforeach
                </dl>
                @if ($selected->notes)<div class="rounded-2xl bg-neutral-50 p-4 text-sm whitespace-pre-line text-neutral-700">{{ $selected->notes }}</div>@endif
                @if ($selected->sellerSubmission)
                    <a href="{{ route('admin.sellers', ['id' => $selected->seller_submission_id]) }}" wire:navigate class="flex items-center gap-2 text-sm font-semibold text-brand-600"><x-icon name="tag" class="size-4"/>Open seller enquiry #{{ $selected->seller_submission_id }}</a>
                @endif
                <x-admin.email-log :emails="$emails"/>
            </div>
            <div class="border-t border-neutral-100 p-4">
                <button type="button" wire:click="delete" wire:confirm="Permanently delete {{ $selected->reference }}? This cannot be undone." class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700"><x-icon name="trash" class="size-4"/>Delete invoice</button>
            </div>
        @endif
    </x-admin.drawer>

    {{-- Create / edit --}}
    <x-admin.modal show="showForm" :title="$editingId ? 'Edit purchase invoice' : 'New purchase invoice'" width="max-w-3xl">
        <form wire:submit="save" class="space-y-6 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Supplier" for="pi-sup" error="form.supplier_id" hint="Leave empty for a private seller.">
                    <select id="pi-sup" wire:model.live="form.supplier_id" class="input"><option value="">Private seller</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                </x-field>
                <x-field label="Supplier's invoice no." for="pi-sref" error="form.supplier_reference" optional><input id="pi-sref" wire:model="form.supplier_reference" class="input"></x-field>
                <x-field label="Seller / supplier name" for="pi-name" error="form.seller_name"><input id="pi-name" wire:model="form.seller_name" class="input @error('form.seller_name') input-error @enderror"></x-field>
                <x-field label="E-mail" for="pi-email" error="form.seller_email" optional><input id="pi-email" type="email" wire:model="form.seller_email" class="input @error('form.seller_email') input-error @enderror"></x-field>
                <x-field label="Phone" for="pi-phone" error="form.seller_phone" optional><input id="pi-phone" wire:model="form.seller_phone" class="input"></x-field>
                <x-field label="Address" for="pi-addr" error="form.seller_address" optional><input id="pi-addr" wire:model="form.seller_address" class="input"></x-field>
            </div>
            <div class="grid gap-5 border-t border-neutral-100 pt-5 sm:grid-cols-2">
                <x-field label="Link to stock car" for="pi-car" error="form.car_id" optional class="sm:col-span-2" hint="Linking lets Insights calculate profit when the car sells.">
                    <select id="pi-car" wire:model.live="form.car_id" class="input"><option value="">—</option>@foreach ($cars as $c)<option value="{{ $c->id }}">{{ $c->year }} {{ $c->make }} {{ $c->model }} · {{ $c->registration ?: 'no reg' }} ({{ $c->status }})</option>@endforeach</select>
                </x-field>
                <x-field label="Vehicle" for="pi-veh" error="form.vehicle_description"><input id="pi-veh" wire:model="form.vehicle_description" class="input @error('form.vehicle_description') input-error @enderror" placeholder="2016 Land Rover Range Rover Evoque"></x-field>
                <div class="grid grid-cols-2 gap-3">
                    <x-field label="Registration" for="pi-reg" error="form.registration"><input id="pi-reg" wire:model="form.registration" class="input uppercase"></x-field>
                    <x-field label="Mileage" for="pi-mi" error="form.mileage"><input id="pi-mi" type="number" wire:model="form.mileage" class="input"></x-field>
                </div>
                <x-field label="VIN" for="pi-vin" error="form.vin" optional class="sm:col-span-2"><input id="pi-vin" wire:model="form.vin" maxlength="17" class="input font-mono uppercase @error('form.vin') input-error @enderror"></x-field>
            </div>
            <div class="grid gap-5 border-t border-neutral-100 pt-5 sm:grid-cols-3">
                <x-field label="Purchase date" for="pi-date" error="form.purchase_date"><input id="pi-date" type="date" wire:model="form.purchase_date" class="input @error('form.purchase_date') input-error @enderror"></x-field>
                <x-field label="Payment due" for="pi-due" error="form.due_on" optional><input id="pi-due" type="date" wire:model="form.due_on" class="input"></x-field>
                <x-field label="Agreed price (£)" for="pi-amt" error="form.amount"><input id="pi-amt" type="number" step="0.01" wire:model="form.amount" class="input @error('form.amount') input-error @enderror"></x-field>
                <x-field label="of which VAT (£)" for="pi-vat" error="form.vat_amount" hint="Trade purchases only."><input id="pi-vat" type="number" step="0.01" wire:model="form.vat_amount" class="input @error('form.vat_amount') input-error @enderror"></x-field>
                <x-field label="Finance settlement (£)" for="pi-fin" error="form.finance_settlement" hint="Paid to seller's lender."><input id="pi-fin" type="number" step="0.01" wire:model="form.finance_settlement" class="input @error('form.finance_settlement') input-error @enderror"></x-field>
                <x-field label="Paid so far (£)" for="pi-paid" error="form.amount_paid"><input id="pi-paid" type="number" step="0.01" wire:model="form.amount_paid" class="input @error('form.amount_paid') input-error @enderror"></x-field>
                <x-field label="Payment method" for="pi-pm" error="form.payment_method">
                    <select id="pi-pm" wire:model="form.payment_method" class="input">@foreach (\App\Models\PurchaseInvoice::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                </x-field>
                <x-field label="Payment reference" for="pi-pref" error="form.payment_reference" optional class="sm:col-span-2"><input id="pi-pref" wire:model="form.payment_reference" class="input"></x-field>
            </div>
            <x-field label="Notes" for="pi-notes" error="form.notes" optional><textarea id="pi-notes" rows="2" wire:model="form.notes" class="input"></textarea></x-field>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary">Save invoice</button></div>
        </form>
    </x-admin.modal>
</div>
