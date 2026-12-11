@props(['label', 'for', 'error' => null, 'hint' => null, 'optional' => false])
<div {{ $attributes }}>
    <label for="{{ $for }}" class="label">{{ $label }} @if ($optional)<span class="font-normal text-neutral-400">(optional)</span>@endif</label>
    {{ $slot }}
    @error($error ?? $for)
        <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-brand-600"><x-icon name="x-circle" class="size-3.5"/>{{ $message }}</p>
    @else
        @if ($hint)<p class="mt-1.5 text-xs text-neutral-400">{{ $hint }}</p>@endif
    @enderror
</div>
