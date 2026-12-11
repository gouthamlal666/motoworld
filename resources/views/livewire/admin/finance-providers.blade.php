@php use App\Support\Money; @endphp
<div class="space-y-6">
    <x-admin.page-header title="Finance providers" subtitle="Manage finance companies used for vehicle sales." icon="bank">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>Add provider</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total providers" :value="$stats['total']" sub="Finance companies" icon="bank" tone="blue"/>
        <x-admin.stat label="With e-mail" :value="$stats['email']" sub="Contactable by e-mail" icon="mail" tone="green"/>
        <x-admin.stat label="With website" :value="$stats['website']" sub="Online provider access" icon="globe" tone="violet"/>
        <x-admin.stat label="Financed sales" :value="$stats['financed']" :sub="Money::gbp($stats['financed_value']).' advanced'" icon="pound" tone="amber"/>
    </div>

    <x-admin.search placeholder="Search provider name, e-mail, phone or website…"/>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
            <div><h3 class="font-display font-bold text-ink-900">Provider list</h3><p class="text-xs text-neutral-500">View and maintain available finance providers.</p></div>
            <span class="chip">{{ $providers->count() }} {{ Str::plural('provider', $providers->count()) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                    <tr><th class="px-5 py-3">Provider</th><th class="hidden px-5 py-3 md:table-cell">Contact</th><th class="hidden px-5 py-3 lg:table-cell">E-mail</th><th class="hidden px-5 py-3 sm:table-cell">Deals</th><th class="px-5 py-3">Website</th><th class="px-5 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($providers as $p)
                        <tr wire:key="fp-{{ $p->id }}" class="{{ $p->is_active ? '' : 'opacity-50' }}">
                            <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-neutral-100 text-neutral-500"><x-icon name="bank" class="size-5"/></span><div><p class="font-semibold text-ink-900">{{ $p->name }}@unless ($p->is_active)<span class="ml-1 text-xs font-normal text-neutral-400">(archived)</span>@endunless</p><p class="text-xs text-neutral-500">{{ $p->contact_name ?: 'Finance provider' }}{{ $p->commission_rate ? ' · '.rtrim(rtrim($p->commission_rate, '0'), '.').'% commission' : '' }}</p></div></div></td>
                            <td class="hidden px-5 py-4 md:table-cell">@if ($p->phone)<a href="tel:{{ $p->phone }}" class="inline-flex items-center gap-1.5 text-sky-700 hover:underline"><x-icon name="phone" class="size-4"/>{{ $p->phone }}</a>@else—@endif</td>
                            <td class="hidden px-5 py-4 lg:table-cell">@if ($p->email)<a href="mailto:{{ $p->email }}" class="inline-flex items-center gap-1.5 text-sky-700 hover:underline"><x-icon name="mail" class="size-4"/>{{ $p->email }}</a>@else—@endif</td>
                            <td class="hidden px-5 py-4 sm:table-cell"><p class="font-medium text-ink-900">{{ $p->sales_count }}</p>@if ($p->sales_sum_finance_amount)<p class="text-xs text-neutral-500">{{ Money::gbp($p->sales_sum_finance_amount) }}</p>@endif</td>
                            <td class="px-5 py-4">@if ($p->website_url)<a href="{{ $p->website_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg border border-sky-200 px-2.5 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-50"><x-icon name="external" class="size-3.5"/>Visit</a>@else—@endif</td>
                            <td class="px-5 py-4"><div class="flex justify-end gap-1.5">
                                <button type="button" wire:click="edit({{ $p->id }})" class="grid size-9 place-items-center rounded-lg border border-sky-200 text-sky-600 hover:bg-sky-50" aria-label="Edit"><x-icon name="pencil" class="size-4"/></button>
                                <button type="button" wire:click="delete({{ $p->id }})" wire:confirm="Delete {{ $p->name }}? Providers used on sales are archived instead." class="grid size-9 place-items-center rounded-lg border border-brand-200 text-brand-600 hover:bg-brand-50" aria-label="Delete"><x-icon name="trash" class="size-4"/></button>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-16 text-center text-neutral-400">No finance providers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-admin.modal show="showForm" :title="$editingId ? 'Edit finance provider' : 'Add finance provider'">
        <form wire:submit="save" class="space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Provider name" for="f-name" error="form.name"><input id="f-name" wire:model="form.name" class="input @error('form.name') input-error @enderror"></x-field>
                <x-field label="Account manager" for="f-cn" error="form.contact_name" optional><input id="f-cn" wire:model="form.contact_name" class="input"></x-field>
                <x-field label="Phone" for="f-ph" error="form.phone" optional><input id="f-ph" type="tel" wire:model="form.phone" class="input"></x-field>
                <x-field label="E-mail" for="f-em" error="form.email" optional><input id="f-em" type="email" wire:model="form.email" class="input @error('form.email') input-error @enderror"></x-field>
                <x-field label="Website / dealer portal" for="f-web" error="form.website" optional><input id="f-web" wire:model="form.website" class="input @error('form.website') input-error @enderror" placeholder="zuto.com"></x-field>
                <x-field label="Commission (%)" for="f-com" error="form.commission_rate" optional><input id="f-com" type="number" step="0.01" wire:model="form.commission_rate" class="input"></x-field>
                <x-field label="Notes" for="f-notes" error="form.notes" optional class="sm:col-span-2"><textarea id="f-notes" rows="2" wire:model="form.notes" class="input" placeholder="Dealer ID, products offered, approval criteria…"></textarea></x-field>
            </div>
            <label class="flex items-center gap-2 text-sm text-neutral-700"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-500">Active — show when recording a finance sale</label>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary">Save provider</button></div>
        </form>
    </x-admin.modal>
</div>
