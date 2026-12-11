@php use App\Support\Money; @endphp
<div class="space-y-6">
    <x-admin.page-header title="Suppliers" subtitle="Trade sellers, auctions, garages and service providers you buy from." icon="building">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            @can('purchasing.manage')<button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>Add supplier</button>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.stat label="Suppliers" :value="$stats['total']" :sub="$stats['active'].' active'" icon="building" tone="blue"/>
        <x-admin.stat label="Auction houses" :value="$counts['auction'] ?? 0" sub="Stock sources" icon="cart" tone="violet"/>
        <x-admin.stat label="Spend with listed suppliers" :value="Money::gbp($stats['spend'])" sub="Purchases + costs" icon="pound" tone="amber"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['' => 'All'] + \App\Models\Supplier::TYPES" :counts="$counts" :current="$type" model="type"/>
        <x-admin.search placeholder="Search name, contact, e-mail or phone…"/>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                <tr><th class="px-5 py-3">Supplier</th><th class="hidden px-5 py-3 md:table-cell">Contact</th><th class="hidden px-5 py-3 lg:table-cell">Purchases</th><th class="hidden px-5 py-3 text-right sm:table-cell">Total spend</th><th class="px-5 py-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($suppliers as $s)
                    <tr wire:key="sup-{{ $s->id }}" class="{{ $s->is_active ? '' : 'opacity-50' }}">
                        <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-neutral-100 text-neutral-500"><x-icon name="building" class="size-5"/></span><div><p class="font-semibold text-ink-900">{{ $s->name }}@unless ($s->is_active)<span class="ml-1 text-xs font-normal text-neutral-400">(archived)</span>@endunless</p><p class="text-xs text-neutral-500">{{ \App\Models\Supplier::TYPES[$s->type] ?? $s->type }}{{ $s->vat_number ? ' · VAT '.$s->vat_number : '' }}</p></div></div></td>
                        <td class="hidden px-5 py-4 md:table-cell">
                            @if ($s->contact_name)<p class="font-medium text-ink-900">{{ $s->contact_name }}</p>@endif
                            @if ($s->phone)<a href="tel:{{ $s->phone }}" class="flex items-center gap-1.5 text-xs text-sky-700 hover:underline"><x-icon name="phone" class="size-3.5"/>{{ $s->phone }}</a>@endif
                            @if ($s->email)<a href="mailto:{{ $s->email }}" class="flex items-center gap-1.5 text-xs text-sky-700 hover:underline"><x-icon name="mail" class="size-3.5"/>{{ $s->email }}</a>@endif
                        </td>
                        <td class="hidden px-5 py-4 lg:table-cell">{{ $s->purchase_invoices_count }} {{ Str::plural('invoice', $s->purchase_invoices_count) }}</td>
                        <td class="hidden px-5 py-4 text-right font-semibold text-ink-900 sm:table-cell">{{ Money::gbp($s->purchase_invoices_sum_amount + $s->costs_sum_amount) }}</td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-1.5">
                            <button type="button" wire:click="edit({{ $s->id }})" class="grid size-9 place-items-center rounded-lg border border-sky-200 text-sky-600 hover:bg-sky-50" aria-label="Edit"><x-icon name="pencil" class="size-4"/></button>
                            <button type="button" wire:click="delete({{ $s->id }})" wire:confirm="Delete {{ $s->name }}? Suppliers with invoices are archived instead." class="grid size-9 place-items-center rounded-lg border border-brand-200 text-brand-600 hover:bg-brand-50" aria-label="Delete"><x-icon name="trash" class="size-4"/></button>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-16 text-center text-neutral-400">No suppliers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.modal show="showForm" :title="$editingId ? 'Edit supplier' : 'Add supplier'">
        <form wire:submit="save" class="space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Business name" for="s-name" error="form.name"><input id="s-name" wire:model="form.name" class="input @error('form.name') input-error @enderror"></x-field>
                <x-field label="Type" for="s-type" error="form.type"><select id="s-type" wire:model="form.type" class="input">@foreach (\App\Models\Supplier::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Contact name" for="s-cn" error="form.contact_name" optional><input id="s-cn" wire:model="form.contact_name" class="input"></x-field>
                <x-field label="Phone" for="s-ph" error="form.phone" optional><input id="s-ph" type="tel" wire:model="form.phone" class="input"></x-field>
                <x-field label="E-mail" for="s-em" error="form.email" optional><input id="s-em" type="email" wire:model="form.email" class="input @error('form.email') input-error @enderror"></x-field>
                <x-field label="VAT number" for="s-vat" error="form.vat_number" optional><input id="s-vat" wire:model="form.vat_number" class="input @error('form.vat_number') input-error @enderror"></x-field>
                <x-field label="Address" for="s-addr" error="form.address" optional class="sm:col-span-2"><input id="s-addr" wire:model="form.address" class="input"></x-field>
                <x-field label="Notes" for="s-notes" error="form.notes" optional class="sm:col-span-2"><textarea id="s-notes" rows="2" wire:model="form.notes" class="input" placeholder="Account number, buyer fees, payment terms…"></textarea></x-field>
            </div>
            <label class="flex items-center gap-2 text-sm text-neutral-700"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-500">Active</label>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary">Save supplier</button></div>
        </form>
    </x-admin.modal>
</div>
