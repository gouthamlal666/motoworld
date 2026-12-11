@php
    use App\Support\Money;
    $locked = $sale && $sale->status === 'cancelled';
    $gbp = fn ($v) => '£'.number_format((float) $v, 2);
@endphp
<div class="space-y-6">
    <x-admin.page-header :title="$sale ? 'Sale '.$sale->invoice_number : 'New sale'" :subtitle="$sale ? 'Created '.$sale->created_at->format('j M Y, H:i').($sale->creator ? ' by '.$sale->creator->name : '') : 'Record a vehicle sale and raise the customer invoice.'" icon="receipt">
        <x-slot:actions>
            <a href="{{ route('admin.sales.index') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            @if ($sale)
                <a href="{{ route('admin.sales.invoice', $sale) }}" target="_blank" class="btn-ghost"><x-icon name="printer" class="size-4"/>Invoice</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if ($sale)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-neutral-200 bg-white/70 px-5 py-3 text-sm">
            <x-status-badge :status="$sale->status"/>
            @if ($sale->confirmed_at)<span class="text-neutral-500">Confirmed {{ $sale->confirmed_at->format('j M Y') }}</span>@endif
            @if ($sale->invoice_sent_at)<span class="inline-flex items-center gap-1 text-neutral-500"><x-icon name="send" class="size-3.5"/>Invoice e-mailed {{ $sale->invoice_sent_at->diffForHumans() }}</span>@endif
            @if ($sale->handed_over_at)<span class="text-neutral-500">Handed over {{ $sale->handed_over_at->format('j M Y') }}</span>@endif
            @if ($enquiry)<a href="{{ route('admin.enquiries', ['id' => $enquiry->id]) }}" wire:navigate class="ml-auto font-semibold text-brand-600">From enquiry #{{ $enquiry->id }} →</a>@endif
        </div>
    @elseif ($enquiry)
        <div class="flex items-center gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-3 text-sm text-sky-800"><x-icon name="inbox" class="size-5"/>Pre-filled from {{ $enquiry->name }}’s enquiry. Saving will link the enquiry and mark it as sold once confirmed.</div>
    @endif

    <form wire:submit="save" class="grid items-start gap-6 xl:grid-cols-3">
        <fieldset @disabled($locked) class="space-y-6 xl:col-span-2">
            {{-- Vehicle --}}
            <section class="card space-y-5 p-6">
                <h3 class="flex items-center gap-2 font-display font-bold text-ink-900"><x-icon name="car" class="size-5 text-brand-500"/>Vehicle</h3>
                <x-field label="Stock vehicle" for="car" error="form.car_id" hint="Selecting a car fills in its details and marks it as sold when the sale is confirmed.">
                    <select id="car" wire:model.live="form.car_id" class="input @error('form.car_id') input-error @enderror">
                        <option value="">— Not from stock (type details below) —</option>
                        @foreach ($cars as $c)
                            <option value="{{ $c->id }}">{{ $c->year }} {{ $c->make }} {{ $c->model }} {{ $c->variant }} · {{ $c->registration ?: 'no reg' }} · £{{ number_format($c->price) }}{{ $c->status !== 'available' ? ' ('.$c->status.')' : '' }}</option>
                        @endforeach
                    </select>
                </x-field>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field label="Description on invoice" for="vd" error="form.vehicle_description" class="sm:col-span-2"><input id="vd" wire:model="form.vehicle_description" class="input @error('form.vehicle_description') input-error @enderror" placeholder="2017 Skoda Rapid Spaceback 1.0 TSI SE"></x-field>
                    <x-field label="Registration" for="reg" error="form.registration"><input id="reg" wire:model.blur="form.registration" class="input font-display font-bold uppercase tracking-wider"></x-field>
                    <x-field label="Mileage at sale" for="mileage" error="form.mileage"><input id="mileage" type="number" wire:model="form.mileage" class="input"></x-field>
                    <x-field label="VIN / chassis number" for="vin" error="form.vin" optional class="sm:col-span-2"><input id="vin" wire:model="form.vin" maxlength="17" class="input font-mono uppercase @error('form.vin') input-error @enderror"></x-field>
                </div>
            </section>

            {{-- Customer --}}
            <section class="card space-y-5 p-6">
                <h3 class="flex items-center gap-2 font-display font-bold text-ink-900"><x-icon name="user" class="size-5 text-brand-500"/>Customer</h3>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field label="Full name" for="cn" error="form.customer_name" class="sm:col-span-2"><input id="cn" wire:model="form.customer_name" class="input @error('form.customer_name') input-error @enderror" autocomplete="off"></x-field>
                    <x-field label="E-mail" for="ce" error="form.customer_email" hint="Needed to e-mail the invoice."><input id="ce" type="email" wire:model="form.customer_email" class="input @error('form.customer_email') input-error @enderror"></x-field>
                    <x-field label="Phone" for="cp" error="form.customer_phone"><input id="cp" type="tel" wire:model="form.customer_phone" class="input"></x-field>
                    <x-field label="Address line 1" for="a1" error="form.address_line1"><input id="a1" wire:model="form.address_line1" class="input"></x-field>
                    <x-field label="Address line 2" for="a2" error="form.address_line2" optional><input id="a2" wire:model="form.address_line2" class="input"></x-field>
                    <x-field label="Town" for="town" error="form.town"><input id="town" wire:model="form.town" class="input"></x-field>
                    <div class="grid grid-cols-2 gap-3">
                        <x-field label="County" for="county" error="form.county" optional><input id="county" wire:model="form.county" class="input"></x-field>
                        <x-field label="Postcode" for="pc" error="form.postcode"><input id="pc" wire:model.blur="form.postcode" class="input uppercase"></x-field>
                    </div>
                </div>
            </section>

            {{-- Pricing --}}
            <section class="card space-y-5 p-6">
                <h3 class="flex items-center gap-2 font-display font-bold text-ink-900"><x-icon name="pound" class="size-5 text-brand-500"/>Price, extras & part exchange</h3>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-field label="Sale date" for="sd" error="form.sale_date"><input id="sd" type="date" wire:model="form.sale_date" class="input @error('form.sale_date') input-error @enderror"></x-field>
                    <x-field label="Vehicle price (£)" for="sp" error="form.sale_price"><input id="sp" type="number" step="0.01" wire:model.live.debounce.400ms="form.sale_price" class="input @error('form.sale_price') input-error @enderror"></x-field>
                    <x-field label="Discount (£)" for="disc" error="form.discount"><input id="disc" type="number" step="0.01" wire:model.live.debounce.400ms="form.discount" class="input"></x-field>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <p class="label mb-0">Extras on the invoice</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (['Extended warranty' => '', 'Delivery' => '', 'Admin fee' => '', 'Fuel' => ''] as $label => $amt)
                                <button type="button" wire:click="addItem('{{ $label }}', '{{ $amt }}')" class="chip hover:bg-white">+ {{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="space-y-2">
                        @foreach ($items as $i => $item)
                            <div wire:key="item-{{ $i }}" class="flex items-start gap-2">
                                <div class="flex-1"><input wire:model.blur="items.{{ $i }}.description" placeholder="Description" class="input @error('items.'.$i.'.description') input-error @enderror"></div>
                                <div class="w-36"><input type="number" step="0.01" wire:model.live.debounce.400ms="items.{{ $i }}.amount" placeholder="£" class="input text-right @error('items.'.$i.'.amount') input-error @enderror"></div>
                                <button type="button" wire:click="removeItem({{ $i }})" class="grid size-10 shrink-0 place-items-center rounded-xl text-neutral-400 hover:bg-brand-50 hover:text-brand-600" aria-label="Remove item"><x-icon name="x" class="size-4"/></button>
                            </div>
                        @endforeach
                        <button type="button" wire:click="addItem" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600"><x-icon name="plus" class="size-4"/>Add line</button>
                    </div>
                </div>

                <div class="grid gap-5 rounded-2xl bg-neutral-50 p-4 sm:grid-cols-3">
                    <x-field label="Part-exchange allowance (£)" for="px" error="form.part_exchange_allowance"><input id="px" type="number" step="0.01" wire:model.live.debounce.400ms="form.part_exchange_allowance" class="input"></x-field>
                    <x-field label="PX registration" for="pxr" error="form.part_exchange_registration" optional><input id="pxr" wire:model="form.part_exchange_registration" class="input uppercase"></x-field>
                    <x-field label="PX vehicle" for="pxd" error="form.part_exchange_description" optional><input id="pxd" wire:model="form.part_exchange_description" class="input" placeholder="2012 Ford Fiesta"></x-field>
                </div>
            </section>

            {{-- Payment --}}
            <section class="card space-y-5 p-6">
                <h3 class="flex items-center gap-2 font-display font-bold text-ink-900"><x-icon name="bank" class="size-5 text-brand-500"/>Payment, warranty & handover</h3>
                <div class="grid grid-cols-3 gap-1 rounded-xl bg-neutral-100 p-1">
                    @foreach (\App\Models\Sale::PAYMENT_METHODS as $k => $l)
                        <button type="button" wire:click="$set('form.payment_method', '{{ $k }}')" @class(['rounded-lg py-2 text-sm font-semibold transition', 'bg-white text-ink-900 shadow-sm' => $form['payment_method'] === $k, 'text-neutral-500 hover:text-ink-900' => $form['payment_method'] !== $k])>{{ $l }}</button>
                    @endforeach
                </div>
                @if ($form['payment_method'] === 'finance')
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field label="Finance provider" for="fp" error="form.finance_provider_id">
                            <select id="fp" wire:model="form.finance_provider_id" class="input @error('form.finance_provider_id') input-error @enderror">
                                <option value="">Select provider…</option>
                                @foreach ($providers as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                            </select>
                        </x-field>
                        <x-field label="Amount financed (£)" for="fa" error="form.finance_amount" hint="Paid to us by the lender — deducted from what the customer pays."><input id="fa" type="number" step="0.01" wire:model.live.debounce.400ms="form.finance_amount" class="input @error('form.finance_amount') input-error @enderror"></x-field>
                    </div>
                    @if ($providers->isEmpty())<p class="text-sm text-amber-700">No finance providers yet — <a href="{{ route('admin.finance-providers') }}" wire:navigate class="font-semibold underline">add one</a>.</p>@endif
                @else
                    @error('form.finance_amount')<p class="text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                @endif
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-field label="Warranty (months)" for="wm" error="form.warranty_months"><input id="wm" type="number" wire:model="form.warranty_months" class="input"></x-field>
                    <x-field label="Warranty provider" for="wp" error="form.warranty_provider"><input id="wp" wire:model="form.warranty_provider" class="input"></x-field>
                    <x-field label="Handover" for="ho" error="form.handover">
                        <select id="ho" wire:model="form.handover" class="input">@foreach (\App\Models\Sale::HANDOVER as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    </x-field>
                </div>
                <x-field label="Notes printed on invoice" for="notes" error="form.notes" optional><textarea id="notes" rows="2" wire:model="form.notes" class="input" placeholder="e.g. Sold with new MOT and full service. Two keys supplied."></textarea></x-field>
                <x-field label="Internal notes" for="inotes" error="form.internal_notes" optional hint="Never shown to the customer."><textarea id="inotes" rows="2" wire:model="form.internal_notes" class="input"></textarea></x-field>
            </section>
        </fieldset>

        {{-- Summary --}}
        <aside class="space-y-5 xl:sticky xl:top-24">
            <div class="card overflow-hidden">
                <div class="bg-ink-900 px-6 py-5 text-white">
                    <p class="text-xs font-semibold tracking-[.18em] text-neutral-400 uppercase">Invoice total</p>
                    <p class="font-display text-3xl font-extrabold">{{ $gbp($totals['total']) }}</p>
                </div>
                <dl class="divide-y divide-neutral-100 px-6 text-sm">
                    <div class="flex justify-between py-2.5"><dt class="text-neutral-500">Vehicle</dt><dd class="font-medium">{{ $gbp((float) ($form['sale_price'] ?: 0)) }}</dd></div>
                    @if ((float) $form['discount'] > 0)<div class="flex justify-between py-2.5"><dt class="text-neutral-500">Discount</dt><dd class="font-medium">−{{ $gbp($form['discount']) }}</dd></div>@endif
                    @if ($totals['extras'])<div class="flex justify-between py-2.5"><dt class="text-neutral-500">Extras</dt><dd class="font-medium">{{ $gbp($totals['extras']) }}</dd></div>@endif
                    @if ((float) $form['part_exchange_allowance'] > 0)<div class="flex justify-between py-2.5"><dt class="text-neutral-500">Part exchange</dt><dd class="font-medium">−{{ $gbp($form['part_exchange_allowance']) }}</dd></div>@endif
                    @if ($totals['finance'] > 0)<div class="flex justify-between py-2.5"><dt class="text-neutral-500">Finance advance</dt><dd class="font-medium">−{{ $gbp($totals['finance']) }}</dd></div>@endif
                    <div class="flex justify-between py-2.5"><dt class="font-semibold text-ink-900">Customer pays</dt><dd class="font-bold text-ink-900">{{ $gbp($totals['customer']) }}</dd></div>
                    @if ($sale)
                        <div class="flex justify-between py-2.5"><dt class="text-neutral-500">Received</dt><dd class="font-medium text-emerald-700">{{ $gbp($totals['paid']) }}</dd></div>
                        <div class="flex justify-between py-2.5"><dt class="font-semibold text-ink-900">Balance due</dt><dd @class(['font-display text-lg font-extrabold', 'text-brand-600' => $totals['balance'] > 0, 'text-emerald-700' => $totals['balance'] <= 0])>{{ $totals['balance'] > 0 ? $gbp($totals['balance']) : 'Paid' }}</dd></div>
                    @endif
                </dl>
                @if ($profit)
                    <div class="border-t border-neutral-100 bg-neutral-50 px-6 py-3 text-xs text-neutral-600">
                        <p class="font-semibold text-ink-900">Vehicle margin (internal)</p>
                        <p>Bought {{ Money::gbp($profit['bought']) }} · costs {{ Money::gbp($profit['costs']) }} → <strong @class(['text-emerald-700' => $profit['profit'] >= 0, 'text-brand-600' => $profit['profit'] < 0])>{{ Money::gbp($profit['profit']) }} gross profit</strong></p>
                    </div>
                @endif
                @unless ($locked)
                    <div class="space-y-2 border-t border-neutral-100 p-4">
                        <button type="submit" class="btn-dark w-full" wire:loading.attr="disabled"><span wire:loading.remove wire:target="save">{{ $sale ? 'Save changes' : 'Save as draft' }}</span><span wire:loading wire:target="save">Saving…</span></button>
                        @if (! $sale || $sale->status === 'draft')
                            <button type="button" wire:click="saveAndConfirm" class="btn-primary w-full"><x-icon name="check-circle" class="size-4"/>Save & confirm sale</button>
                        @endif
                    </div>
                @endunless
            </div>

            @if ($sale)
                <div class="card space-y-3 p-5">
                    <p class="font-display font-bold text-ink-900">Actions</p>
                    @if ($sale->customer_email && $sale->status !== 'cancelled')
                        <button type="button" wire:click="sendInvoice" wire:confirm="E-mail invoice {{ $sale->invoice_number }} to {{ $sale->customer_email }}?" class="btn-ghost w-full"><x-icon name="send" class="size-4"/>{{ $sale->invoice_sent_at ? 'Re-send' : 'E-mail' }} invoice to customer</button>
                    @endif
                    @if ($sale->status === 'confirmed')
                        <button type="button" wire:click="complete" class="btn-ghost w-full" @disabled(! $sale->is_paid) title="{{ $sale->is_paid ? '' : 'Record full payment first' }}"><x-icon name="flag" class="size-4"/>Mark completed & handed over</button>
                    @endif
                    @if ($sale->status === 'draft')
                        <button type="button" wire:click="confirm" class="btn-ghost w-full"><x-icon name="check-circle" class="size-4"/>Confirm sale</button>
                        <button type="button" wire:click="delete" wire:confirm="Delete draft {{ $sale->invoice_number }}? This cannot be undone." class="w-full py-1 text-sm font-medium text-brand-600 hover:text-brand-700">Delete draft</button>
                    @elseif ($sale->status !== 'cancelled')
                        <button type="button" wire:click="cancel" wire:confirm="Cancel sale {{ $sale->invoice_number }}? The car will be returned to stock. The invoice number is kept for your records." class="w-full py-1 text-sm font-medium text-brand-600 hover:text-brand-700">Cancel sale</button>
                    @endif
                    @error('status')<p class="text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                </div>

                <div class="card space-y-4 p-5">
                    <p class="font-display font-bold text-ink-900">Payments received</p>
                    <ul class="divide-y divide-neutral-100 text-sm">
                        @forelse ($sale->payments as $p)
                            <li wire:key="pay-{{ $p->id }}" class="flex items-center gap-3 py-2">
                                <div class="flex-1"><p class="font-medium text-ink-900">{{ $gbp($p->amount) }} · {{ \App\Models\Sale::PAYMENT_TYPES[$p->method] ?? $p->method }}</p><p class="text-xs text-neutral-500">{{ $p->paid_on->format('j M Y') }}{{ $p->reference ? ' · '.$p->reference : '' }}</p></div>
                                @unless ($locked)<button type="button" wire:click="removePayment({{ $p->id }})" wire:confirm="Remove this payment?" class="text-neutral-400 hover:text-brand-600" aria-label="Remove payment"><x-icon name="trash" class="size-4"/></button>@endunless
                            </li>
                        @empty
                            <li class="py-2 text-neutral-400">No payments recorded yet.</li>
                        @endforelse
                    </ul>
                    @if (! $locked && $sale->balance_due > 0)
                        <div class="space-y-2 rounded-2xl bg-neutral-50 p-3">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="0.01" wire:model="payAmount" placeholder="£ amount" class="input @error('payAmount') input-error @enderror" aria-label="Payment amount">
                                <input type="date" wire:model="payDate" class="input" aria-label="Payment date">
                            </div>
                            <select wire:model="payMethod" class="input" aria-label="Payment method">@foreach (\App\Models\Sale::PAYMENT_TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                            <input wire:model="payReference" placeholder="Reference (optional)" class="input">
                            @error('payAmount')<p class="text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                            <button type="button" wire:click="addPayment" class="btn-dark btn-sm w-full">Record payment</button>
                        </div>
                    @endif
                </div>

                <div class="card p-5"><x-admin.email-log :emails="$emails"/>@if ($emails->isEmpty())<p class="text-sm text-neutral-400">No e-mails sent for this sale yet.</p>@endif</div>
            @endif
        </aside>
    </form>
</div>
