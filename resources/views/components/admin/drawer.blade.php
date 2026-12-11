@props(['show', 'close'])
<div x-data x-show="{{ $show }}" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="{{ $close }}">
    <div class="absolute inset-0 bg-ink-950/40" x-transition.opacity @click="{{ $close }}"></div>
    <div class="absolute inset-y-0 right-0 flex w-full max-w-xl flex-col bg-white shadow-2xl" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full">
        {{ $slot }}
    </div>
</div>
