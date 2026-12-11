{{-- Centered modal bound to a boolean Livewire property, e.g. <x-admin.modal show="showForm" title="Add supplier"> --}}
@props(['show', 'title' => null, 'width' => 'max-w-2xl'])
<div x-data x-show="$wire.{{ $show }}" x-cloak class="fixed inset-0 z-50 overflow-y-auto" @keydown.escape.window="$wire.{{ $show }} = false">
    <div class="fixed inset-0 bg-ink-950/50" x-transition.opacity @click="$wire.{{ $show }} = false"></div>
    <div class="relative flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
        <div {{ $attributes->merge(['class' => "relative w-full {$width} rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl"]) }} x-transition>
            @if ($title)
                <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4">
                    <h2 class="font-display text-lg font-bold text-ink-900">{{ $title }}</h2>
                    <button type="button" @click="$wire.{{ $show }} = false" class="grid size-9 place-items-center rounded-lg hover:bg-neutral-100" aria-label="Close"><x-icon name="x" class="size-5"/></button>
                </div>
            @endif
            {{ $slot }}
        </div>
    </div>
</div>
