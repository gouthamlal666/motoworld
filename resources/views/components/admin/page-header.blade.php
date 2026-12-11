@props(['title', 'subtitle' => null, 'icon' => null])
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-start gap-4">
        @if ($icon)<span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon :name="$icon" class="size-6"/></span>@endif
        <div>
            <h2 class="font-display text-2xl font-bold text-ink-900">{{ $title }}</h2>
            @if ($subtitle)<p class="mt-0.5 text-sm text-neutral-500">{{ $subtitle }}</p>@endif
        </div>
    </div>
    @if (isset($actions) && $actions->isNotEmpty())<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endif
</div>
