@php $gbp = fn ($v) => '£'.number_format((float) $v, 2); @endphp
<div class="space-y-6">
    <x-admin.page-header title="Seller enquiries" subtitle="Manage vehicle selling enquiries, send offers and raise purchase invoices." icon="tag">
        <x-slot:actions><a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a></x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total enquiries" :value="$stats['total']" sub="Seller submissions" icon="inbox" tone="blue"/>
        <x-admin.stat label="Reviewed" :value="$stats['reviewed']" sub="Checked by admin" icon="eye" tone="blue"/>
        <x-admin.stat label="Confirmed" :value="$stats['confirmed']" sub="Cars purchased" icon="check-circle" tone="green"/>
        <x-admin.stat label="Pending" :value="$stats['pending']" sub="Awaiting confirmation" icon="clock" tone="amber"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['' => 'All', 'pending' => 'Pending'] + \App\Models\SellerSubmission::STATUSES" :counts="$counts->all() + ['' => $stats['total']]" :current="$status"/>
        <x-admin.search placeholder="Search seller, e-mail, phone, make, model or year…"/>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
            <div><h3 class="font-display font-bold text-ink-900">Seller enquiry list</h3><p class="text-xs text-neutral-500">Review vehicle submissions and seller details.</p></div>
            <span class="chip">{{ $items->total() }} {{ Str::plural('enquiry', $items->total()) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                    <tr><th class="px-5 py-3">Seller</th><th class="hidden px-5 py-3 lg:table-cell">Contact</th><th class="px-5 py-3">Vehicle</th><th class="hidden px-5 py-3 md:table-cell">Asking / offer</th><th class="hidden px-5 py-3 sm:table-cell">Reviewed</th><th class="px-5 py-3">Status</th><th class="hidden px-5 py-3 xl:table-cell">Submitted</th></tr>
                </thead>
                <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                    @forelse ($items as $s)
                        <tr wire:key="s-{{ $s->id }}" wire:click="select({{ $s->id }})" class="cursor-pointer hover:bg-neutral-50 {{ $selectedId === $s->id ? 'bg-brand-50/50' : '' }}">
                            <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-neutral-100 text-neutral-500"><x-icon name="user" class="size-5"/></span><div><p class="font-semibold text-ink-900">{{ $s->name }}</p><p class="text-xs text-neutral-500">Seller enquiry #{{ $s->id }}</p></div></div></td>
                            <td class="hidden px-5 py-4 lg:table-cell"><p class="flex items-center gap-1.5 text-sky-700"><x-icon name="mail" class="size-3.5"/>{{ $s->email }}</p><p class="flex items-center gap-1.5 text-sky-700"><x-icon name="phone" class="size-3.5"/>{{ $s->phone }}</p></td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="hidden shrink-0 rounded-md border border-ink-900 bg-amber-300 px-2 py-0.5 font-display text-xs font-extrabold tracking-wider text-ink-900 sm:inline">{{ $s->registration }}</span>
                                    <div><p class="font-semibold text-ink-900">{{ $s->make }} {{ $s->model }}</p><p class="text-xs text-neutral-500">{{ $s->year }} · {{ number_format($s->mileage) }} mi @if ($s->outstanding_finance) · <span class="text-brand-700">Finance owing</span>@endif</p></div>
                                </div>
                            </td>
                            <td class="hidden px-5 py-4 whitespace-nowrap md:table-cell">{{ $s->asking_price ? '£'.number_format($s->asking_price) : '—' }}<span class="text-neutral-400"> / </span><span class="font-semibold text-ink-900">{{ $s->offer_amount ? '£'.number_format($s->offer_amount) : '—' }}</span></td>
                            <td class="hidden px-5 py-4 sm:table-cell">@if ($s->reviewed_at)<x-status-badge status="searching" label="Reviewed"/>@else<x-status-badge status="draft" label="Pending"/>@endif</td>
                            <td class="px-5 py-4"><x-status-badge :status="$s->status"/>@if ($s->purchaseInvoice)<p class="mt-1 text-xs text-neutral-500">{{ $s->purchaseInvoice->reference }}</p>@endif</td>
                            <td class="hidden px-5 py-4 whitespace-nowrap xl:table-cell"><p class="text-ink-900">{{ $s->created_at->format('d M Y') }}</p><p class="text-xs text-neutral-400">{{ $s->created_at->format('H:i') }}</p></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-16 text-center text-neutral-400">No seller enquiries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="border-t border-neutral-100 p-4">{{ $items->links() }}</div>@endif
    </div>

    <x-admin.drawer show="$wire.selectedId" close="$wire.set('selectedId', null)">
        @if ($selected)
            @php $inv = $selected->purchaseInvoice; @endphp
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
                <div>
                    <span class="rounded-md border border-ink-900 bg-amber-300 px-2 py-0.5 font-display text-sm font-extrabold tracking-wider text-ink-900">{{ $selected->registration }}</span>
                    <h2 class="mt-2 font-display text-lg font-bold text-ink-900">{{ $selected->vehicle_title }}</h2>
                    <p class="text-xs text-neutral-500">Enquiry #{{ $selected->id }} · received {{ $selected->created_at->format('j M Y, H:i') }}</p>
                </div>
                <button type="button" wire:click="$set('selectedId', null)" class="grid size-9 place-items-center rounded-lg hover:bg-neutral-100" aria-label="Close"><x-icon name="x" class="size-5"/></button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto p-6">
                {{-- Pipeline --}}
                @php
                    $steps = [
                        ['Received', true, $selected->created_at],
                        ['Reviewed', (bool) $selected->reviewed_at, $selected->reviewed_at],
                        ['Offer sent', (bool) $selected->offer_sent_at || in_array($selected->status, ['offer_made', 'purchased']), $selected->offer_sent_at],
                        ['Purchased', (bool) $inv, $inv?->purchase_date],
                    ];
                @endphp
                <ol class="grid grid-cols-4 gap-2">
                    @foreach ($steps as [$label, $done, $at])
                        <li class="text-center">
                            <span @class(['mx-auto grid size-8 place-items-center rounded-full text-xs font-bold', 'bg-emerald-600 text-white' => $done, 'bg-neutral-100 text-neutral-400' => ! $done])>@if ($done)<x-icon name="check" class="size-4"/>@else{{ $loop->iteration }}@endif</span>
                            <p class="mt-1 text-xs font-semibold {{ $done ? 'text-ink-900' : 'text-neutral-400' }}">{{ $label }}</p>
                            @if ($at)<p class="text-[10px] text-neutral-400">{{ $at->format('j M') }}</p>@endif
                        </li>
                    @endforeach
                </ol>

                <div class="grid grid-cols-3 gap-2">
                    <a href="tel:{{ $selected->phone }}" class="btn-dark btn-sm"><x-icon name="phone" class="size-4"/>Call</a>
                    <a href="mailto:{{ $selected->email }}?subject={{ rawurlencode('Your '.$selected->make.' '.$selected->model.' ('.$selected->registration.')') }}" class="btn-ghost btn-sm"><x-icon name="mail" class="size-4"/>Email</a>
                    @if (! $selected->reviewed_at)
                        <button type="button" wire:click="markReviewed" class="btn-ghost btn-sm"><x-icon name="eye" class="size-4"/>Reviewed</button>
                    @else
                        <a href="https://www.check-mot.service.gov.uk/results?registration={{ urlencode(str_replace(' ', '', $selected->registration)) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="shield" class="size-4"/>MOT history</a>
                    @endif
                </div>

                @if ($inv)
                    {{-- Purchased: invoice summary --}}
                    <div class="overflow-hidden rounded-2xl border border-emerald-200">
                        <div class="flex items-center justify-between bg-emerald-50 px-4 py-3">
                            <div><p class="text-xs font-semibold tracking-wider text-emerald-700 uppercase">Purchase invoice</p><p class="font-display text-lg font-bold text-ink-900">{{ $inv->reference }}</p></div>
                            <x-status-badge :status="$inv->payment_status"/>
                        </div>
                        <dl class="divide-y divide-neutral-100 text-sm">
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-neutral-500">Agreed price</dt><dd class="font-bold text-ink-900">{{ $gbp($inv->amount) }}</dd></div>
                            @if ((float) $inv->finance_settlement > 0)<div class="flex justify-between px-4 py-2.5"><dt class="text-neutral-500">Finance settlement</dt><dd class="font-medium">−{{ $gbp($inv->finance_settlement) }}</dd></div>@endif
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-neutral-500">Payable to seller</dt><dd class="font-medium">{{ $gbp($inv->net_to_seller) }}</dd></div>
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-neutral-500">Paid</dt><dd class="font-medium">{{ $gbp($inv->amount_paid) }}{{ $inv->paid_on ? ' · '.$inv->paid_on->format('j M') : '' }}</dd></div>
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-neutral-500">Seller e-mailed</dt><dd class="font-medium">{{ $inv->seller_notified_at?->format('j M Y, H:i') ?? 'Not yet' }}</dd></div>
                        </dl>
                        <div class="grid grid-cols-3 gap-2 border-t border-neutral-100 p-3">
                            <a href="{{ route('admin.purchasing.print', $inv) }}" target="_blank" class="btn-ghost btn-sm"><x-icon name="printer" class="size-4"/>Print</a>
                            <button type="button" wire:click="resendInvoice" wire:confirm="E-mail purchase invoice {{ $inv->reference }} to {{ $selected->email }}?" class="btn-ghost btn-sm"><x-icon name="send" class="size-4"/>{{ $inv->seller_notified_at ? 'Re-send' : 'E-mail' }}</button>
                            <a href="{{ route('admin.purchasing.invoices', ['id' => $inv->id]) }}" wire:navigate class="btn-dark btn-sm">Payments</a>
                        </div>
                        @if ($inv->car)
                            <a href="{{ route('admin.cars.edit', $inv->car) }}" wire:navigate class="flex items-center gap-2 border-t border-neutral-100 px-4 py-3 text-sm font-semibold text-brand-600 hover:bg-neutral-50"><x-icon name="car" class="size-4"/>Stock record: {{ $inv->car->full_title }} <x-status-badge :status="$inv->car->status" class="ml-auto"/></a>
                        @endif
                    </div>
                @elsecan('sellers.buy')
                    {{-- Offer --}}
                    <div class="space-y-3 rounded-2xl border border-neutral-200 p-4">
                        <div class="flex items-center justify-between">
                            <p class="font-display font-bold text-ink-900">Offer</p>
                            @if ($selected->offer_sent_at)<span class="text-xs text-neutral-500">Last sent {{ $selected->offer_sent_at->diffForHumans() }}</span>@endif
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <x-field label="Offer (£)" for="offer" error="offer"><input id="offer" type="number" wire:model="offer" class="input font-display text-lg font-bold @error('offer') input-error @enderror" placeholder="{{ $selected->asking_price }}"></x-field>
                            <x-field label="Valid until" for="ovu" error="offerValidUntil"><input id="ovu" type="date" wire:model="offerValidUntil" class="input @error('offerValidUntil') input-error @enderror"></x-field>
                        </div>
                        @if ($selected->asking_price)<p class="-mt-1 text-xs text-neutral-500">Seller is asking £{{ number_format($selected->asking_price) }}.</p>@endif
                        <x-field label="Personal message" for="omsg" error="offerMessage" optional><textarea id="omsg" rows="2" wire:model="offerMessage" class="input" placeholder="Thanks for the photos — we’ve allowed for the scuff on the rear bumper…"></textarea></x-field>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="flex items-center gap-2 text-sm text-neutral-700"><input type="checkbox" wire:model="offerEmail" class="size-4 accent-brand-500">E-mail offer to {{ $selected->email }}</label>
                            <button type="button" wire:click="sendOffer" class="btn-dark btn-sm" wire:loading.attr="disabled"><x-icon name="send" class="size-4"/>{{ $selected->offer_sent_at ? 'Update offer' : 'Send offer' }}</button>
                        </div>
                    </div>

                    @if ($selected->status !== 'declined')
                        <button type="button" wire:click="openPurchase" class="btn-primary w-full"><x-icon name="check-circle" class="size-4"/>Seller accepted — buy this car</button>
                    @endif
                @endif

                @if ($selected->photo_urls)
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($selected->photo_urls as $url)<a href="{{ $url }}" target="_blank"><img src="{{ $url }}" alt="" class="aspect-square w-full rounded-xl object-cover hover:opacity-90"></a>@endforeach
                    </div>
                @endif

                <dl class="divide-y divide-neutral-100 rounded-2xl border border-neutral-200 text-sm">
                    @foreach (['Mileage' => number_format($selected->mileage).' miles', 'Fuel / gearbox' => $selected->fuel_type.' · '.$selected->transmission, 'VIN' => $selected->vin, 'Outstanding finance' => $selected->outstanding_finance ? 'Yes' : 'No', 'Asking price' => $selected->asking_price ? '£'.number_format($selected->asking_price) : 'Wants an offer', 'Known issues' => $selected->known_issues] as $k => $v)
                        @if ($v)<div class="flex justify-between gap-4 px-4 py-2.5"><dt class="shrink-0 text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium text-ink-900">{{ $v }}</dd></div>@endif
                    @endforeach
                </dl>
                <div>
                    <p class="label">Seller</p>
                    <dl class="divide-y divide-neutral-100 rounded-2xl border border-neutral-200 text-sm">
                        @foreach (['Name' => $selected->name, 'Email' => $selected->email, 'Phone' => $selected->phone, 'Prefers' => \App\Models\SellerSubmission::CONTACT_PREFERENCES[$selected->contact_preference] ?? $selected->contact_preference, 'Address' => $selected->address, 'T&Cs' => 'v'.$selected->terms_version.' accepted '.$selected->terms_accepted_at->format('j M Y H:i'), 'Reviewed' => $selected->reviewed_at ? $selected->reviewed_at->format('j M Y').($selected->reviewer ? ' by '.$selected->reviewer->name : '') : null] as $k => $v)
                            @if ($v)<div class="flex justify-between gap-4 px-4 py-2.5"><dt class="shrink-0 text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium break-all text-ink-900">{{ $v }}</dd></div>@endif
                        @endforeach
                    </dl>
                </div>

                @unless ($inv)
                    <div>
                        <p class="label">Status</p>
                        <select wire:change="setStatus($event.target.value)" class="input">
                            @foreach (\App\Models\SellerSubmission::STATUSES as $k => $l)@continue($k === 'purchased')<option value="{{ $k }}" @selected($selected->status === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                @endunless

                <div>
                    <x-field label="Internal notes" for="notes"><textarea id="notes" rows="3" wire:model="notes" class="input" placeholder="Call notes, condition on inspection…"></textarea></x-field>
                    <button type="button" wire:click="saveNotes" class="btn-dark btn-sm mt-2">Save notes</button>
                </div>

                <x-admin.email-log :emails="$selected->emails"/>
                <button type="button" wire:click="resendAcknowledgement" class="text-xs font-semibold text-neutral-500 hover:text-brand-600">Re-send “we’ve received your details” e-mail</button>
            </div>
            <div class="border-t border-neutral-100 p-4">
                <button type="button" wire:click="delete" wire:confirm="Permanently delete this seller enquiry and its photos? This cannot be undone." class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700"><x-icon name="trash" class="size-4"/>Delete enquiry</button>
            </div>
        @endif
    </x-admin.drawer>

    {{-- Purchase modal --}}
    <x-admin.modal show="showPurchase" title="Buy this car & raise purchase invoice">
        @if ($selected && ! $selected->purchaseInvoice)
            <form wire:submit="confirmPurchase" class="space-y-5 p-6">
                <div class="flex items-center gap-3 rounded-2xl bg-neutral-50 p-3 text-sm"><span class="rounded-md border border-ink-900 bg-amber-300 px-2 py-0.5 font-display text-xs font-extrabold tracking-wider text-ink-900">{{ $selected->registration }}</span><span class="font-semibold text-ink-900">{{ $selected->vehicle_title }}</span><span class="ml-auto text-neutral-500">{{ $selected->name }}</span></div>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-field label="Agreed price (£)" for="p-amt" error="purchase.amount"><input id="p-amt" type="number" step="0.01" wire:model="purchase.amount" class="input font-display font-bold @error('purchase.amount') input-error @enderror"></x-field>
                    <x-field label="Purchase date" for="p-date" error="purchase.purchase_date"><input id="p-date" type="date" wire:model="purchase.purchase_date" class="input"></x-field>
                    <x-field label="Mileage at collection" for="p-mi" error="purchase.mileage"><input id="p-mi" type="number" wire:model="purchase.mileage" class="input @error('purchase.mileage') input-error @enderror"></x-field>
                    <x-field label="VIN" for="p-vin" error="purchase.vin" optional class="sm:col-span-3" hint="From the V5C, section E. Printed on the seller’s invoice."><input id="p-vin" wire:model="purchase.vin" maxlength="17" class="input font-mono uppercase @error('purchase.vin') input-error @enderror"></x-field>
                    @if ($selected->outstanding_finance)
                        <x-field label="Finance settlement (£)" for="p-fin" error="purchase.finance_settlement" class="sm:col-span-3" hint="Seller declared outstanding finance. Enter the settlement figure we pay to their lender — it is deducted from what we pay the seller."><input id="p-fin" type="number" step="0.01" wire:model="purchase.finance_settlement" class="input @error('purchase.finance_settlement') input-error @enderror"></x-field>
                    @endif
                    <x-field label="Payment method" for="p-pm" error="purchase.payment_method"><select id="p-pm" wire:model="purchase.payment_method" class="input">@foreach (\App\Models\PurchaseInvoice::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                    <x-field label="Paid already (£)" for="p-paid" error="purchase.amount_paid"><input id="p-paid" type="number" step="0.01" wire:model="purchase.amount_paid" class="input @error('purchase.amount_paid') input-error @enderror"></x-field>
                    <x-field label="Payment reference" for="p-ref" error="purchase.payment_reference" optional><input id="p-ref" wire:model="purchase.payment_reference" class="input"></x-field>
                </div>
                <x-field label="Note on the invoice" for="p-notes" error="purchase.notes" optional><textarea id="p-notes" rows="2" wire:model="purchase.notes" class="input" placeholder="Collected with 2 keys, V5C and full service history."></textarea></x-field>
                <div class="space-y-2 rounded-2xl bg-neutral-50 p-4 text-sm">
                    <label class="flex items-start gap-2 text-neutral-700"><input type="checkbox" wire:model="purchase.add_to_stock" class="mt-0.5 size-4 accent-brand-500"><span><strong>Add to stock as a draft</strong> — copies the seller’s photos so you can price and publish it after preparation.</span></label>
                    <label class="flex items-start gap-2 text-neutral-700"><input type="checkbox" wire:model="purchase.email_seller" class="mt-0.5 size-4 accent-brand-500"><span><strong>E-mail the purchase invoice to {{ $selected->email }}</strong> — includes vehicle, price, finance settlement, payment status and the seller’s declaration, plus a printable link.</span></label>
                </div>
                <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showPurchase = false" class="btn-ghost">Cancel</button><button class="btn-primary" wire:loading.attr="disabled">Confirm purchase</button></div>
            </form>
        @endif
    </x-admin.modal>
</div>
