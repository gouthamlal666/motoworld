<div class="space-y-6">
    <x-admin.page-header title="Roles & permissions" subtitle="Bundle permissions into roles, then give each staff member a role." icon="shield">
        <x-slot:actions>
            <a href="{{ route('admin.staff') }}" wire:navigate class="btn-ghost"><x-icon name="users" class="size-4"/>Staff</a>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>New role</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $r)
            @php $perms = $r->effectivePermissions(); $mine = auth()->user()->canGrantRole($r); @endphp
            <div wire:key="role-{{ $r->id }}" class="card flex flex-col p-6">
                <div class="flex items-start gap-3">
                    <span @class(['grid size-11 shrink-0 place-items-center rounded-2xl', 'bg-amber-100 text-amber-700' => $r->is_system, 'bg-sky-50 text-sky-600' => ! $r->is_system])><x-icon :name="$r->is_system ? 'shield' : 'user'" class="size-5"/></span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-display text-lg font-bold text-ink-900">{{ $r->name }}</h3>
                        <p class="text-sm text-neutral-500">{{ $r->description }}</p>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2 text-xs">
                    <span class="chip">{{ $r->active_count }} active {{ Str::plural('user', $r->active_count) }}</span>
                    <span class="chip">{{ $r->is_system ? 'All' : count($perms).' of '.$total }} permissions</span>
                </div>
                <ul class="mt-4 flex-1 space-y-1 text-sm">
                    @if ($r->is_system)
                        <li class="flex items-center gap-2 text-neutral-600"><x-icon name="check" class="size-4 text-emerald-600"/>Everything, including staff & roles</li>
                        <li class="flex items-center gap-2 text-neutral-600"><x-icon name="lock" class="size-4 text-neutral-400"/>Built-in — cannot be edited or deleted</li>
                    @else
                        @foreach ($groups as $group => $items)
                            @php $has = array_intersect(array_keys($items), $perms); @endphp
                            @if ($has)
                                <li class="flex gap-2 text-neutral-600"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600"/><span><span class="font-semibold text-ink-900">{{ $group }}:</span> {{ collect($has)->map(fn ($p) => $items[$p][0])->implode(', ') }}</span></li>
                            @endif
                        @endforeach
                    @endif
                </ul>
                @if (! $r->is_system && $mine)
                    <div class="mt-5 flex gap-2 border-t border-neutral-100 pt-4">
                        <button type="button" wire:click="edit({{ $r->id }})" class="btn-ghost btn-sm"><x-icon name="pencil" class="size-4"/>Edit</button>
                        <button type="button" wire:click="create({{ $r->id }})" class="btn-ghost btn-sm" title="Start a new role from this one">Duplicate</button>
                        <button type="button" wire:click="delete({{ $r->id }})" wire:confirm="Delete the {{ $r->name }} role?" class="ml-auto grid size-9 place-items-center rounded-lg text-neutral-400 hover:bg-brand-50 hover:text-brand-600" aria-label="Delete role"><x-icon name="trash" class="size-4"/></button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <x-admin.modal show="showForm" :title="$editingId ? 'Edit role' : 'New role'" width="max-w-3xl">
        <form wire:submit="save" class="space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Role name" for="r-name" error="name"><input id="r-name" wire:model="name" class="input @error('name') input-error @enderror" placeholder="e.g. Workshop manager"></x-field>
                <x-field label="Description" for="r-desc" error="description" optional><input id="r-desc" wire:model="description" class="input" placeholder="What this person does"></x-field>
            </div>
            <div>
                <p class="label">Permissions <span class="font-normal text-neutral-400">— “Manage” includes “View”</span></p>
                @error('permissions')<p class="mb-2 text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($groups as $group => $items)
                        <fieldset wire:key="g-{{ $group }}" class="rounded-2xl border border-neutral-200 p-4" x-data="{ keys: @js(array_keys($items)) }">
                            <legend class="flex w-full items-center justify-between px-1 text-sm font-bold text-ink-900">
                                {{ $group }}
                                <button type="button" class="ml-3 text-xs font-semibold text-brand-600"
                                    @click="const all = keys.every(k => $wire.permissions.includes(k)); $wire.permissions = all ? $wire.permissions.filter(p => !keys.includes(p)) : [...new Set([...$wire.permissions, ...keys])]">All / none</button>
                            </legend>
                            <div class="mt-2 space-y-2">
                                @foreach ($items as $key => [$label, $hint])
                                    @php $allowed = auth()->user()->hasPermission($key); @endphp
                                    <label @class(['flex gap-3 rounded-xl p-2', 'cursor-pointer hover:bg-neutral-50' => $allowed, 'opacity-40' => ! $allowed]) title="{{ $allowed ? '' : 'You don’t have this permission yourself' }}">
                                        <input type="checkbox" wire:model="permissions" value="{{ $key }}" class="mt-0.5 size-4 accent-brand-600" @disabled(! $allowed)>
                                        <span><span class="block text-sm font-medium text-ink-900">{{ $label }}</span><span class="block text-xs text-neutral-500">{{ $hint }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Save role' : 'Create role' }}</button></div>
        </form>
    </x-admin.modal>
</div>
