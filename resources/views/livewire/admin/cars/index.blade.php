<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1 rounded-xl bg-white p-1 shadow-sm ring-1 ring-neutral-200">
            @foreach (['' => 'All'] + \App\Models\Car::STATUSES as $key => $label)
                <button type="button" wire:click="$set('status', '{{ $key }}')" @class(['rounded-lg px-3 py-1.5 text-sm font-medium transition', 'bg-ink-900 text-white' => $status === $key, 'text-neutral-600 hover:bg-neutral-100' => $status !== $key])>
                    {{ $label }} <span class="ml-1 text-xs opacity-60">{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
                </button>
            @endforeach
        </div>
        @can('cars.manage')<a href="{{ route('admin.cars.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="size-4"/>Add car</a>@endcan
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 border-b border-neutral-100 p-4">
            <div class="relative flex-1"><x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-neutral-400"/><input type="search" wire:model.live.debounce.300ms="search" placeholder="Search make, model, reg…" class="input pl-9"></div>
            <select wire:model.live="sort" class="input !w-auto">
                <option value="newest">Newest first</option><option value="oldest">Oldest stock</option><option value="price_desc">Price high–low</option><option value="price_asc">Price low–high</option><option value="views">Most viewed</option>
            </select>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                    <tr><th class="px-4 py-3">Car</th><th class="px-4 py-3">Price</th><th class="hidden px-4 py-3 md:table-cell">Mileage</th><th class="hidden px-4 py-3 lg:table-cell">Stats</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                    @forelse ($cars as $car)
                        <tr wire:key="car-{{ $car->id }}" class="hover:bg-neutral-50/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative size-14 shrink-0 overflow-hidden rounded-lg bg-neutral-100">
                                        @if ($car->cover_url)<img src="{{ $car->cover_thumb_url }}" alt="" class="size-full object-cover">@else<x-icon name="car" class="m-auto mt-4 size-6 text-neutral-300"/>@endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.cars.edit', $car) }}" wire:navigate class="font-semibold text-ink-900 hover:text-brand-600">{{ $car->year }} {{ $car->title }}</a>
                                        <p class="truncate text-xs text-neutral-500">{{ $car->variant }} · {{ $car->fuel_type }} · {{ $car->transmission }}</p>
                                        <p class="text-xs text-neutral-400">Added {{ $car->created_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-semibold text-ink-900">{{ $car->price_formatted }}</td>
                            <td class="hidden px-4 py-3 text-neutral-600 md:table-cell">{{ $car->mileage_formatted }}</td>
                            <td class="hidden px-4 py-3 text-xs text-neutral-500 lg:table-cell">
                                <span class="inline-flex items-center gap-1"><x-icon name="eye" class="size-3.5"/>{{ $car->views }}</span>
                                <span class="ml-3 inline-flex items-center gap-1"><x-icon name="inbox" class="size-3.5"/>{{ $car->enquiries_count }}</span>
                                <span class="ml-3 inline-flex items-center gap-1"><x-icon name="photo" class="size-3.5"/>{{ $car->images_count }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <select wire:change="setStatus({{ $car->id }}, $event.target.value)" class="rounded-lg border-neutral-200 bg-transparent py-1 pr-7 pl-2 text-xs font-semibold" aria-label="Status">
                                    @foreach (\App\Models\Car::STATUSES as $k => $l)<option value="{{ $k }}" @selected($car->status === $k)>{{ $l }}</option>@endforeach
                                </select>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="toggleFeatured({{ $car->id }})" class="grid size-8 place-items-center rounded-lg hover:bg-neutral-100 {{ $car->is_featured ? 'text-brand-500' : 'text-neutral-300' }}" title="{{ $car->is_featured ? 'Unfeature' : 'Feature' }}"><x-icon name="star" class="size-4"/></button>
                                    <a href="{{ route('cars.show', $car) }}" target="_blank" class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-neutral-100" title="View on site"><x-icon name="external" class="size-4"/></a>
                                    <a href="{{ route('admin.cars.edit', $car) }}" wire:navigate class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-neutral-100" title="Edit"><x-icon name="pencil" class="size-4"/></a>
                                    <button type="button" wire:click="delete({{ $car->id }})" wire:confirm="Delete the {{ $car->full_title }}? This also removes its photos and cannot be undone." class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-brand-50 hover:text-brand-600" title="Delete"><x-icon name="trash" class="size-4"/></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-16 text-center text-neutral-400">No cars found. <a href="{{ route('admin.cars.create') }}" wire:navigate class="font-semibold text-brand-600">Add one</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($cars->hasPages())<div class="border-t border-neutral-100 p-4">{{ $cars->links() }}</div>@endif
    </div>
</div>
