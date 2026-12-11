@props(['car'])
<article data-reveal {{ $attributes->merge(['class' => 'glass group relative flex flex-col overflow-hidden rounded-3xl p-1.5 transition duration-300 hover:-translate-y-1 hover:border-white hover:bg-white/75 hover:shadow-[inset_0_1px_0_rgb(255_255_255/.9),0_24px_50px_-18px_rgb(179_41_39/.35)]']) }}>
    <a href="{{ route('cars.show', $car) }}" wire:navigate class="relative block aspect-[4/3] overflow-hidden rounded-[1.25rem] bg-neutral-200">
        @if ($car->cover_thumb_url)
            <img src="{{ $car->cover_thumb_url }}" alt="{{ $car->full_title }}" loading="lazy" decoding="async" width="720" height="540" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="grid size-full place-items-center text-neutral-300"><x-icon name="car" class="size-16"/></div>
        @endif
        <div class="absolute inset-x-0 top-0 flex items-start justify-between p-3">
            <div class="flex flex-wrap gap-1.5">
                @if ($car->status === 'reserved')
                    <span class="badge bg-white text-brand-600 ring-1 ring-brand-500">Reserved</span>
                @elseif ($car->status === 'sold')
                    <span class="badge bg-ink-900 text-white">Sold</span>
                @elseif ($car->created_at?->gt(now()->subDays(14)))
                    <span class="badge bg-brand-500 text-white">Just arrived</span>
                @endif
                @if ($car->ulez_compliant)
                    <span class="badge border border-white/40 bg-white/60 text-ink-900 backdrop-blur-md">ULEZ ✓</span>
                @endif
            </div>
            <span class="badge border border-white/20 bg-black/35 text-white backdrop-blur-md"><x-icon name="photo" class="mr-1 size-3.5"/>{{ $car->images_count ?? $car->images->count() }}</span>
        </div>
    </a>
    <div class="flex flex-1 flex-col px-4 pt-4 pb-3.5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="truncate font-display text-lg font-bold text-ink-900">
                    <a href="{{ route('cars.show', $car) }}" wire:navigate class="after:absolute after:inset-0">{{ $car->title }}</a>
                </h3>
                <p class="truncate text-sm text-neutral-500">{{ $car->variant ?: ' ' }}</p>
            </div>
            <p class="shrink-0 font-display text-xl font-extrabold text-ink-900">{{ $car->price_formatted }}</p>
        </div>
        <dl class="mt-4 grid grid-cols-2 gap-x-3 gap-y-2 text-sm text-neutral-600">
            <div class="flex items-center gap-2"><x-icon name="calendar" class="size-4 text-neutral-400"/><dt class="sr-only">Year</dt><dd>{{ $car->year }}</dd></div>
            <div class="flex items-center gap-2"><x-icon name="gauge" class="size-4 text-neutral-400"/><dt class="sr-only">Mileage</dt><dd>{{ $car->mileage_formatted }}</dd></div>
            <div class="flex items-center gap-2"><x-icon name="fuel" class="size-4 text-neutral-400"/><dt class="sr-only">Fuel</dt><dd>{{ $car->fuel_type }}</dd></div>
            <div class="flex items-center gap-2"><x-icon name="cog" class="size-4 text-neutral-400"/><dt class="sr-only">Gearbox</dt><dd>{{ $car->transmission }}</dd></div>
        </dl>
        <div class="mt-5 flex items-center justify-between border-t border-black/5 pt-3.5 text-sm">
            <span class="text-neutral-500">{{ config('motoworld.warranty_days') }}-day warranty</span>
            <span class="inline-flex items-center gap-1 font-semibold text-brand-600">View car <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1"/></span>
        </div>
    </div>
</article>
