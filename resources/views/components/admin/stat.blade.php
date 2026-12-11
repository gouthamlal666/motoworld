@props(['label', 'value', 'sub' => null, 'icon' => null, 'tone' => 'neutral', 'href' => null, 'change' => null])
@php
    $tones = [
        'neutral' => ['text-ink-900', 'bg-neutral-100 text-neutral-600'],
        'green' => ['text-emerald-700', 'bg-emerald-50 text-emerald-600'],
        'red' => ['text-brand-600', 'bg-brand-50 text-brand-600'],
        'amber' => ['text-amber-600', 'bg-amber-50 text-amber-600'],
        'blue' => ['text-sky-700', 'bg-sky-50 text-sky-600'],
        'violet' => ['text-violet-700', 'bg-violet-50 text-violet-600'],
    ];
    [$valueClass, $iconClass] = $tones[$tone] ?? $tones['neutral'];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif {{ $attributes->merge(['class' => 'card block p-5'.($href ? ' transition hover:-translate-y-0.5 hover:shadow-lg' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-neutral-500">{{ $label }}</p>
        @if ($icon)<span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $iconClass }}"><x-icon :name="$icon" class="size-5"/></span>@endif
    </div>
    <p class="-mt-2 font-display text-3xl font-extrabold tracking-tight {{ $valueClass }}">{{ $value }}</p>
    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-neutral-400">
        @if ($change !== null)
            <span @class(['inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-semibold', 'bg-emerald-50 text-emerald-700' => $change >= 0, 'bg-brand-50 text-brand-700' => $change < 0])><x-icon :name="$change >= 0 ? 'trend' : 'trend-down'" class="size-3"/>{{ $change > 0 ? '+' : '' }}{{ $change }}%</span>
        @endif
        @if ($sub)<span>{{ $sub }}</span>@endif
    </div>
</{{ $tag }}>
