@props(['placeholder' => 'Search…', 'model' => 'search'])
<div class="relative min-w-60 flex-1">
    <x-icon name="search" class="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-neutral-400"/>
    <input type="search" wire:model.live.debounce.300ms="{{ $model }}" placeholder="{{ $placeholder }}" class="input pl-10" aria-label="{{ $placeholder }}">
</div>
