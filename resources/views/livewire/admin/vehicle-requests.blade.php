<div class="space-y-6">
    <x-admin.page-header title="Vehicle requests" subtitle="Manage customer vehicle requests and sourcing progress." icon="list">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            @can('requests.manage')<button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>New request</button>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-admin.stat label="Total requests" :value="$stats['total']" sub="All vehicle requests" icon="list" tone="blue"/>
        <x-admin.stat label="Active requests" :value="$stats['active']" sub="Currently in progress" icon="search" tone="blue"/>
        <x-admin.stat label="Urgent / high" :value="$stats['urgent']" sub="High priority requests" icon="warning" :tone="$stats['urgent'] ? 'red' : 'neutral'"/>
        <x-admin.stat label="Overdue follow-ups" :value="$stats['overdue']" sub="Customer needs a call" icon="bell" :tone="$stats['overdue'] ? 'red' : 'neutral'"/>
        <x-admin.stat label="Completed" :value="$stats['completed']" sub="Successfully completed" icon="check-circle" tone="green"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['open' => 'Open', 'overdue' => 'Overdue', 'new' => 'New', 'searching' => 'Searching', 'matched' => 'Matched', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'all' => 'All']" :current="$status"/>
        <select wire:model.live="priority" class="input w-auto" aria-label="Priority"><option value="">Any priority</option>@foreach (\App\Models\VehicleRequest::PRIORITIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <x-admin.search placeholder="Search request, customer, vehicle, staff or status…"/>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
            <div><h3 class="font-display font-bold text-ink-900">Request list</h3><p class="text-xs text-neutral-500">Track customer requirements, sourcing and assigned staff.</p></div>
            <span class="chip">{{ $requests->total() }} {{ Str::plural('request', $requests->total()) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                    <tr><th class="px-5 py-3">Request</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Vehicle</th><th class="hidden px-5 py-3 lg:table-cell">Budget</th><th class="px-5 py-3">Status</th><th class="hidden px-5 py-3 md:table-cell">Priority</th><th class="hidden px-5 py-3 xl:table-cell">Assigned</th><th class="hidden px-5 py-3 lg:table-cell">Follow-up</th></tr>
                </thead>
                <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                    @forelse ($requests as $r)
                        <tr wire:key="vr-{{ $r->id }}" wire:click="$set('selectedId', {{ $r->id }})" class="cursor-pointer hover:bg-neutral-50 {{ $selectedId === $r->id ? 'bg-brand-50/50' : '' }}">
                            <td class="px-5 py-4"><p class="font-display font-bold whitespace-nowrap text-ink-900"># {{ $r->reference }}</p><p class="text-xs text-neutral-500">{{ $r->created_at->format('d M Y') }}</p></td>
                            <td class="px-5 py-4"><p class="font-medium text-ink-900">{{ $r->customer_name }}</p><p class="text-xs text-neutral-500">{{ $r->customer_phone ?: $r->customer_email }}</p></td>
                            <td class="px-5 py-4"><p class="font-semibold text-ink-900">{{ $r->vehicle_label }}</p><p class="text-xs text-neutral-500">{{ collect([$r->year_from ? $r->year_from.'+' : null, $r->fuel_type, $r->transmission, $r->max_mileage ? '≤'.number_format($r->max_mileage).' mi' : null])->filter()->join(' · ') ?: 'Any spec' }}</p></td>
                            <td class="hidden px-5 py-4 whitespace-nowrap text-neutral-600 lg:table-cell">{{ $r->budget_label }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$r->status"/>@if ($r->matchedCar)<p class="mt-1 max-w-36 truncate text-xs text-violet-700">{{ $r->matchedCar->title }}</p>@endif</td>
                            <td class="hidden px-5 py-4 md:table-cell"><x-status-badge :status="$r->priority"/></td>
                            <td class="hidden px-5 py-4 xl:table-cell">{{ $r->assignee?->name ?? 'Not assigned' }}</td>
                            <td class="hidden px-5 py-4 whitespace-nowrap lg:table-cell">@if ($r->follow_up_on)<span @class(['font-semibold text-brand-600' => $r->is_overdue, 'text-neutral-600' => ! $r->is_overdue])>{{ $r->follow_up_on->format('d M') }}</span>@else<span class="text-neutral-400">—</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-16 text-center text-neutral-400">No vehicle requests here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())<div class="border-t border-neutral-100 p-4">{{ $requests->links() }}</div>@endif
    </div>

    <x-admin.drawer show="$wire.selectedId" close="$wire.set('selectedId', null)">
        @if ($selected)
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
                <div><p class="text-xs text-neutral-500">{{ $selected->reference }} · opened {{ $selected->created_at->diffForHumans() }}</p><h2 class="font-display text-lg font-bold text-ink-900">{{ $selected->vehicle_label }} for {{ $selected->customer_name }}</h2></div>
                <button type="button" wire:click="$set('selectedId', null)" class="grid size-9 place-items-center rounded-lg hover:bg-neutral-100" aria-label="Close"><x-icon name="x" class="size-5"/></button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto p-6">
                <div class="grid grid-cols-3 gap-2">
                    @if ($selected->customer_phone)<a href="tel:{{ $selected->customer_phone }}" class="btn-dark btn-sm"><x-icon name="phone" class="size-4"/>Call</a>@endif
                    @if ($selected->customer_email)<a href="mailto:{{ $selected->customer_email }}?subject={{ rawurlencode('Your '.$selected->vehicle_label.' request ('.$selected->reference.')') }}" class="btn-ghost btn-sm"><x-icon name="mail" class="size-4"/>Email</a>@endif
                    <button type="button" wire:click="edit({{ $selected->id }})" class="btn-ghost btn-sm"><x-icon name="pencil" class="size-4"/>Edit</button>
                </div>

                <div>
                    <p class="label">Status</p>
                    <div class="grid grid-cols-5 gap-1 rounded-xl bg-neutral-100 p-1">
                        @foreach (\App\Models\VehicleRequest::STATUSES as $k => $l)
                            <button type="button" wire:click="setStatus('{{ $k }}')" @class(['rounded-lg py-2 text-xs font-semibold transition', 'bg-white text-ink-900 shadow-sm' => $selected->status === $k, 'text-neutral-500 hover:text-ink-900' => $selected->status !== $k])>{{ $l }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="label">Assigned to</p>
                        <select wire:change="assign($event.target.value)" class="input"><option value="">Not assigned</option>@foreach ($staff as $u)<option value="{{ $u->id }}" @selected($selected->assigned_to === $u->id)>{{ $u->name }}</option>@endforeach</select>
                    </div>
                    <div>
                        <p class="label">Follow-up</p>
                        <p @class(['input flex items-center justify-between', 'border-brand-300 text-brand-700' => $selected->is_overdue])>{{ $selected->follow_up_on?->format('D j M') ?? 'None' }}@if ($selected->is_overdue)<span class="text-xs font-bold">OVERDUE</span>@endif</p>
                        <div class="mt-1 flex gap-2 text-xs font-semibold text-brand-600"><button type="button" wire:click="snooze(1)">Tomorrow</button><button type="button" wire:click="snooze(3)">+3 days</button><button type="button" wire:click="snooze(7)">+1 week</button></div>
                    </div>
                </div>

                <dl class="divide-y divide-neutral-100 rounded-2xl border border-neutral-200 text-sm">
                    @foreach ([
                        'Vehicle' => $selected->vehicle_label, 'Years' => $selected->year_from || $selected->year_to ? ($selected->year_from ?: 'Any').' – '.($selected->year_to ?: 'newest') : null,
                        'Max mileage' => $selected->max_mileage ? number_format($selected->max_mileage).' mi' : null, 'Budget' => $selected->budget_label,
                        'Fuel' => $selected->fuel_type, 'Gearbox' => $selected->transmission, 'Body' => $selected->body_type, 'Colour' => $selected->colour,
                        'Phone' => $selected->customer_phone, 'E-mail' => $selected->customer_email, 'Priority' => \App\Models\VehicleRequest::PRIORITIES[$selected->priority],
                    ] as $k => $v)
                        @if ($v)<div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium break-all text-ink-900">{{ $v }}</dd></div>@endif
                    @endforeach
                </dl>
                @if ($selected->notes)<div class="rounded-2xl bg-neutral-50 p-4 text-sm whitespace-pre-line text-neutral-700">{{ $selected->notes }}</div>@endif

                @if ($selected->matchedCar)
                    <div>
                        <p class="label">Matched car</p>
                        <div class="flex items-center gap-3 rounded-2xl border border-violet-200 bg-violet-50/50 p-3">
                            <img src="{{ $selected->matchedCar->cover_thumb_url }}" class="size-14 rounded-lg object-cover" alt="">
                            <div class="flex-1"><a href="{{ route('admin.cars.edit', $selected->matchedCar) }}" wire:navigate class="text-sm font-semibold text-ink-900 hover:text-brand-600">{{ $selected->matchedCar->full_title }}</a><p class="text-xs text-neutral-500">{{ $selected->matchedCar->price_formatted }} · {{ $selected->matchedCar->mileage_formatted }}</p></div>
                            <button type="button" wire:click="unlinkCar" class="text-xs font-semibold text-brand-600">Unlink</button>
                        </div>
                    </div>
                @endif

                @if ($matches->isNotEmpty())
                    <div>
                        <p class="label">Stock matches <span class="font-normal text-neutral-400">({{ $matches->count() }})</span></p>
                        <ul class="space-y-2">
                            @foreach ($matches as $car)
                                <li wire:key="m-{{ $car->id }}" class="flex items-center gap-3 rounded-2xl border border-neutral-200 p-3">
                                    <img src="{{ $car->cover_thumb_url }}" class="size-12 rounded-lg object-cover" alt="">
                                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-ink-900">{{ $car->full_title }}</p><p class="text-xs text-neutral-500">{{ $car->price_formatted }} · {{ $car->mileage_formatted }} · {{ $car->fuel_type }}</p></div>
                                    @if ($selected->matched_car_id !== $car->id)
                                        <div class="flex shrink-0 flex-col gap-1">
                                            <button type="button" wire:click="linkCar({{ $car->id }})" class="text-xs font-semibold text-ink-900 hover:text-brand-600">Match</button>
                                            @if ($selected->customer_email)<button type="button" wire:click="linkCar({{ $car->id }}, true)" wire:confirm="Match and e-mail this car to {{ $selected->customer_email }}?" class="text-xs font-semibold text-brand-600">Match & e-mail</button>@endif
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @elseif (in_array($selected->status, \App\Models\VehicleRequest::OPEN) && ! $selected->matchedCar)
                    <div class="rounded-2xl border border-dashed border-neutral-300 p-4 text-center text-sm text-neutral-500">No stock matches yet. Cars that fit this request will appear here automatically when added.</div>
                @endif

                <x-admin.email-log :emails="$emails"/>
            </div>
            <div class="border-t border-neutral-100 p-4">
                <button type="button" wire:click="delete" wire:confirm="Permanently delete request {{ $selected->reference }}?" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700"><x-icon name="trash" class="size-4"/>Delete request</button>
            </div>
        @endif
    </x-admin.drawer>

    <x-admin.modal show="showForm" :title="$editingId ? 'Edit vehicle request' : 'New vehicle request'" width="max-w-3xl">
        <form wire:submit="save" class="space-y-6 p-6">
            <div class="grid gap-5 sm:grid-cols-3">
                <x-field label="Customer name" for="v-cn" error="form.customer_name"><input id="v-cn" wire:model="form.customer_name" class="input @error('form.customer_name') input-error @enderror"></x-field>
                <x-field label="Phone" for="v-ph" error="form.customer_phone"><input id="v-ph" type="tel" wire:model="form.customer_phone" class="input @error('form.customer_phone') input-error @enderror"></x-field>
                <x-field label="E-mail" for="v-em" error="form.customer_email"><input id="v-em" type="email" wire:model="form.customer_email" class="input @error('form.customer_email') input-error @enderror"></x-field>
            </div>
            <div class="grid gap-5 border-t border-neutral-100 pt-5 sm:grid-cols-4">
                <x-field label="Make" for="v-make" error="form.make"><input id="v-make" wire:model="form.make" list="makes" class="input @error('form.make') input-error @enderror"></x-field>
                <x-field label="Model" for="v-model" error="form.model" optional><input id="v-model" wire:model="form.model" class="input"></x-field>
                <x-field label="Year from" for="v-yf" error="form.year_from" optional><input id="v-yf" type="number" wire:model="form.year_from" class="input"></x-field>
                <x-field label="Year to" for="v-yt" error="form.year_to" optional><input id="v-yt" type="number" wire:model="form.year_to" class="input @error('form.year_to') input-error @enderror"></x-field>
                <x-field label="Budget from (£)" for="v-bmin" error="form.budget_min" optional><input id="v-bmin" type="number" wire:model="form.budget_min" class="input"></x-field>
                <x-field label="Budget up to (£)" for="v-bmax" error="form.budget_max" optional><input id="v-bmax" type="number" wire:model="form.budget_max" class="input @error('form.budget_max') input-error @enderror"></x-field>
                <x-field label="Max mileage" for="v-mm" error="form.max_mileage" optional><input id="v-mm" type="number" wire:model="form.max_mileage" class="input"></x-field>
                <x-field label="Colour" for="v-col" error="form.colour" optional><input id="v-col" wire:model="form.colour" class="input"></x-field>
                <x-field label="Fuel" for="v-fuel" error="form.fuel_type" optional><select id="v-fuel" wire:model="form.fuel_type" class="input"><option value="">Any</option>@foreach (\App\Models\Car::FUELS as $f)<option>{{ $f }}</option>@endforeach</select></x-field>
                <x-field label="Gearbox" for="v-tr" error="form.transmission" optional><select id="v-tr" wire:model="form.transmission" class="input"><option value="">Any</option>@foreach (\App\Models\Car::TRANSMISSIONS as $t)<option>{{ $t }}</option>@endforeach</select></x-field>
                <x-field label="Body" for="v-body" error="form.body_type" optional class="sm:col-span-2"><select id="v-body" wire:model="form.body_type" class="input"><option value="">Any</option>@foreach (\App\Models\Car::BODY_TYPES as $b)<option>{{ $b }}</option>@endforeach</select></x-field>
            </div>
            <div class="grid gap-5 border-t border-neutral-100 pt-5 sm:grid-cols-4">
                <x-field label="Status" for="v-st" error="form.status"><select id="v-st" wire:model="form.status" class="input">@foreach (\App\Models\VehicleRequest::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Priority" for="v-pr" error="form.priority"><select id="v-pr" wire:model="form.priority" class="input">@foreach (\App\Models\VehicleRequest::PRIORITIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Assigned staff" for="v-as" error="form.assigned_to"><select id="v-as" wire:model="form.assigned_to" class="input"><option value="">Not assigned</option>@foreach ($staff as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></x-field>
                <x-field label="Follow up on" for="v-fu" error="form.follow_up_on"><input id="v-fu" type="date" wire:model="form.follow_up_on" class="input"></x-field>
            </div>
            <x-field label="Notes" for="v-notes" error="form.notes" optional><textarea id="v-notes" rows="3" wire:model="form.notes" class="input" placeholder="Must have tow bar, prefers dark colours, part-exchanging a 2014 Polo…"></textarea></x-field>
            <datalist id="makes">@foreach (['Audi', 'BMW', 'Citroën', 'Fiat', 'Ford', 'Honda', 'Hyundai', 'Jaguar', 'Kia', 'Land Rover', 'Mazda', 'Mercedes-Benz', 'MINI', 'Nissan', 'Peugeot', 'Renault', 'SEAT', 'Skoda', 'Tesla', 'Toyota', 'Vauxhall', 'Volkswagen', 'Volvo'] as $m)<option value="{{ $m }}">@endforeach</datalist>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary">Save request</button></div>
        </form>
    </x-admin.modal>
</div>
