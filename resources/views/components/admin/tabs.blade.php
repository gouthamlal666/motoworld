{{-- Filter pills: $options = ['' => 'All', 'new' => 'New', …], $counts keyed the same; binds to $model. --}}
@props(['options', 'counts' => null, 'model' => 'status', 'current' => ''])
<div class="no-scrollbar flex gap-1 overflow-x-auto rounded-xl bg-white p-1 shadow-sm ring-1 ring-neutral-200">
    @foreach ($options as $key => $label)
        <button type="button" wire:click="$set('{{ $model }}', '{{ $key }}')" @class(['shrink-0 rounded-lg px-3 py-1.5 text-sm font-medium transition', 'bg-ink-900 text-white' => (string) $current === (string) $key, 'text-neutral-600 hover:bg-neutral-100' => (string) $current !== (string) $key])>
            {{ $label }}@if ($counts !== null) <span class="ml-1 text-xs opacity-60">{{ $key === '' ? ($counts[''] ?? collect($counts)->sum()) : ($counts[$key] ?? 0) }}</span>@endif
        </button>
    @endforeach
</div>
