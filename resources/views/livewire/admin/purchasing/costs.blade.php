@php use App\Support\Money; $gbp = fn ($v) => '£'.number_format((float) $v, 2); @endphp
<div class="space-y-6">
    <x-admin.page-header title="Business costs" subtitle="Reconditioning spend per car and running costs of the business." icon="wrench">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            @can('purchasing.manage')<button type="button" wire:click="create({{ $car ?: 'null' }})" class="btn-primary"><x-icon name="plus" class="size-4"/>Add cost</button>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total costs (net)" :value="Money::gbp($stats['total'])" :sub="$range->label.' · '.$stats['count'].' entries'" icon="pound"/>
        <x-admin.stat label="Vehicle reconditioning" :value="Money::gbp($stats['recon'])" sub="Counted against car margins" icon="wrench" tone="amber"/>
        <x-admin.stat label="Overheads" :value="Money::gbp($stats['overheads'])" sub="Rent, advertising, wages…" icon="building" tone="violet"/>
        <x-admin.stat label="VAT paid" :value="Money::gbp($stats['vat'], true)" sub="Potentially reclaimable" icon="receipt" tone="blue"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <select wire:model.live="period" class="input w-auto" aria-label="Period">@foreach (\App\Support\DateRange::PRESETS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <select wire:model.live="category" class="input w-auto" aria-label="Category"><option value="">All categories</option>@foreach (\App\Models\BusinessCost::categoryOptions() as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <x-admin.search placeholder="Search description or reference…"/>
    </div>

    @if ($filterCar)
        <div class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><x-icon name="car" class="size-5"/>Showing costs for <strong>{{ $filterCar->full_title }}</strong><button type="button" wire:click="$set('car', '')" class="ml-auto font-semibold underline">Clear</button></div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="card overflow-hidden xl:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                        <tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Description</th><th class="hidden px-5 py-3 md:table-cell">Vehicle</th><th class="px-5 py-3 text-right">Net</th><th class="hidden px-5 py-3 text-right sm:table-cell">VAT</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                        @forelse ($costs as $cost)
                            <tr wire:key="cost-{{ $cost->id }}" class="hover:bg-neutral-50/70">
                                <td class="px-5 py-3 whitespace-nowrap text-neutral-600">{{ $cost->incurred_on->format('d M Y') }}</td>
                                <td class="px-5 py-3"><p class="font-medium text-ink-900">{{ $cost->description }}</p><p class="text-xs text-neutral-500">{{ $cost->category_label }}{{ $cost->supplier ? ' · '.$cost->supplier->name : '' }}{{ $cost->reference ? ' · '.$cost->reference : '' }}</p></td>
                                <td class="hidden px-5 py-3 md:table-cell">@if ($cost->car)<button type="button" wire:click="$set('car', '{{ $cost->car_id }}')" class="text-left text-xs font-semibold text-ink-900 hover:text-brand-600">{{ $cost->car->year }} {{ $cost->car->title }}<span class="block font-normal text-neutral-500">{{ $cost->car->registration }}</span></button>@else<span class="text-xs text-neutral-400">Overhead</span>@endif</td>
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap text-ink-900">{{ $gbp($cost->amount) }}</td>
                                <td class="hidden px-5 py-3 text-right whitespace-nowrap text-neutral-500 sm:table-cell">{{ (float) $cost->vat_amount ? $gbp($cost->vat_amount) : '—' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        @if ($cost->receipt_path)<a href="{{ route('admin.purchasing.receipt', $cost) }}" target="_blank" class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-neutral-100" aria-label="View receipt" title="Receipt"><x-icon name="paperclip" class="size-4"/></a>@endif
                                        <button type="button" wire:click="edit({{ $cost->id }})" class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-neutral-100" aria-label="Edit"><x-icon name="pencil" class="size-4"/></button>
                                        <button type="button" wire:click="delete({{ $cost->id }})" wire:confirm="Delete this cost{{ $cost->receipt_path ? ' and its receipt' : '' }}?" class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-brand-50 hover:text-brand-600" aria-label="Delete"><x-icon name="trash" class="size-4"/></button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-16 text-center text-neutral-400">No costs recorded for {{ strtolower($range->label) }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($costs->hasPages())<div class="border-t border-neutral-100 p-4">{{ $costs->links() }}</div>@endif
        </div>

        <div class="card p-6">
            <h3 class="font-display font-bold text-ink-900">By category</h3>
            <p class="text-xs text-neutral-500">{{ $range->label }}</p>
            <ul class="mt-4 space-y-3">
                @php $max = max(1, $byCategory->max() ?? 1); @endphp
                @forelse ($byCategory as $cat => $sum)
                    <li>
                        <div class="flex justify-between text-sm"><button type="button" wire:click="$set('category', '{{ $cat }}')" class="font-medium text-ink-900 hover:text-brand-600">{{ \App\Models\BusinessCost::CATEGORIES[$cat][0] ?? $cat }}</button><span class="text-neutral-600">{{ Money::gbp($sum) }}</span></div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-neutral-100"><div @class(['h-full rounded-full', 'bg-amber-500' => \App\Models\BusinessCost::CATEGORIES[$cat][1] ?? false, 'bg-violet-500' => ! (\App\Models\BusinessCost::CATEGORIES[$cat][1] ?? false)]) style="width: {{ $sum / $max * 100 }}%"></div></div>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-neutral-400">Nothing yet.</li>
                @endforelse
            </ul>
            <div class="mt-5 flex gap-4 text-xs text-neutral-500"><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-amber-500"></span>Vehicle</span><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-violet-500"></span>Overhead</span></div>
        </div>
    </div>

    <x-admin.modal show="showForm" :title="$editingId ? 'Edit cost' : 'Add cost'">
        <form wire:submit="save" class="space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Category" for="c-cat" error="form.category">
                    <select id="c-cat" wire:model="form.category" class="input">
                        <optgroup label="Vehicle reconditioning">@foreach (\App\Models\BusinessCost::CATEGORIES as $k => [$l, $v])@if ($v)<option value="{{ $k }}">{{ $l }}</option>@endif @endforeach</optgroup>
                        <optgroup label="Overheads">@foreach (\App\Models\BusinessCost::CATEGORIES as $k => [$l, $v])@unless ($v)<option value="{{ $k }}">{{ $l }}</option>@endunless @endforeach</optgroup>
                    </select>
                </x-field>
                <x-field label="Date" for="c-date" error="form.incurred_on"><input id="c-date" type="date" wire:model="form.incurred_on" class="input @error('form.incurred_on') input-error @enderror"></x-field>
                <x-field label="Description" for="c-desc" error="form.description" class="sm:col-span-2"><input id="c-desc" wire:model="form.description" class="input @error('form.description') input-error @enderror" placeholder="Front brake pads & discs"></x-field>
                <x-field label="Vehicle" for="c-car" error="form.car_id" optional>
                    <select id="c-car" wire:model="form.car_id" class="input"><option value="">Not vehicle-specific</option>@foreach ($cars as $c)<option value="{{ $c->id }}">{{ $c->year }} {{ $c->make }} {{ $c->model }} · {{ $c->registration ?: 'no reg' }}</option>@endforeach</select>
                </x-field>
                <x-field label="Supplier" for="c-sup" error="form.supplier_id" optional>
                    <select id="c-sup" wire:model="form.supplier_id" class="input"><option value="">—</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                </x-field>
                <x-field label="Net amount (£)" for="c-amt" error="form.amount">
                    <input id="c-amt" type="number" step="0.01" wire:model="form.amount" class="input @error('form.amount') input-error @enderror">
                    <button type="button" wire:click="splitVat" class="mt-1 text-xs font-semibold text-brand-600">Amount includes 20% VAT? Split it</button>
                </x-field>
                <x-field label="VAT (£)" for="c-vat" error="form.vat_amount"><input id="c-vat" type="number" step="0.01" wire:model="form.vat_amount" class="input"></x-field>
                <x-field label="Paid by" for="c-pm" error="form.payment_method">
                    <select id="c-pm" wire:model="form.payment_method" class="input">@foreach (['card' => 'Card', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'direct_debit' => 'Direct debit'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                </x-field>
                <x-field label="Reference / invoice no." for="c-ref" error="form.reference" optional><input id="c-ref" wire:model="form.reference" class="input"></x-field>
                <x-field label="Receipt" for="c-rec" error="receipt" optional class="sm:col-span-2" hint="JPG, PNG or PDF up to 10MB. Stored privately.">
                    <input id="c-rec" type="file" wire:model="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-neutral-100 file:px-3 file:py-1 file:text-sm">
                    <div wire:loading wire:target="receipt" class="mt-1 text-xs text-neutral-500">Uploading…</div>
                </x-field>
            </div>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary" wire:loading.attr="disabled" wire:target="receipt,save">Save cost</button></div>
        </form>
    </x-admin.modal>
</div>
