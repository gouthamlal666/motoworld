<div class="space-y-6">
    <x-admin.page-header title="Staff" subtitle="Who can sign in to the admin, and what their role lets them do." icon="users">
        <x-slot:actions>
            <a href="{{ route('admin.roles') }}" wire:navigate class="btn-ghost"><x-icon name="shield" class="size-4"/>Roles & permissions</a>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>Add staff member</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($roles->take(3) as $r)
            <x-admin.stat :label="$r->name" :value="$r->users_count" :sub="Str::limit($r->description, 48)" :icon="$r->is_system ? 'shield' : 'user'" :tone="$r->is_system ? 'amber' : 'blue'"/>
        @endforeach
        <x-admin.stat label="Deactivated" :value="$inactive" sub="Cannot sign in" icon="ban" tone="neutral"/>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <select wire:model.live="role" class="input w-auto" aria-label="Filter by role">
            <option value="">All roles</option>
            @foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->name }} ({{ $r->users_count }})</option>@endforeach
            <option value="inactive">Deactivated</option>
        </select>
        <x-admin.search placeholder="Search name or e-mail…"/>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs font-semibold tracking-wider text-neutral-500 uppercase">
                <tr><th class="px-5 py-3">Name</th><th class="px-5 py-3">Role</th><th class="hidden px-5 py-3 md:table-cell">Last sign-in</th><th class="hidden px-5 py-3 lg:table-cell">Added</th><th class="px-5 py-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-neutral-100" wire:loading.class="opacity-60">
                @forelse ($users as $u)
                    @php $locked = ! auth()->user()->canGrantRole($u->role); $self = $u->is(auth()->user()); @endphp
                    <tr wire:key="u-{{ $u->id }}" @class(['opacity-50' => ! $u->is_active])>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-neutral-100 font-bold text-neutral-600">{{ Str::of($u->name)->substr(0, 1)->upper() }}</span>
                                <div class="min-w-0"><p class="font-semibold text-ink-900">{{ $u->name }} @if ($self)<span class="chip ml-1">You</span>@endif @unless ($u->is_active)<span class="ml-1 text-xs font-normal text-neutral-500">(deactivated)</span>@endunless</p><p class="truncate text-xs text-neutral-500">{{ $u->email }}</p></div>
                            </div>
                        </td>
                        <td class="px-5 py-4"><span @class(['inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-800' => $u->role->is_system, 'bg-sky-50 text-sky-700' => ! $u->role->is_system])>@if ($u->role->is_system)<x-icon name="shield" class="size-3.5"/>@endif{{ $u->role->name }}</span></td>
                        <td class="hidden px-5 py-4 whitespace-nowrap text-neutral-600 md:table-cell">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="hidden px-5 py-4 text-xs text-neutral-500 lg:table-cell">{{ $u->created_at->format('d M Y') }}{{ $u->creator ? ' by '.$u->creator->name : '' }}</td>
                        <td class="px-5 py-4">
                            @if ($locked)
                                <p class="text-right text-xs text-neutral-400">Owner only</p>
                            @else
                                <div class="flex justify-end gap-1.5">
                                    <button type="button" wire:click="edit({{ $u->id }})" class="grid size-9 place-items-center rounded-lg border border-sky-200 text-sky-600 hover:bg-sky-50" title="Edit" aria-label="Edit {{ $u->name }}"><x-icon name="pencil" class="size-4"/></button>
                                    @unless ($self)
                                        <button type="button" wire:click="toggleActive({{ $u->id }})" @if ($u->is_active) wire:confirm="Deactivate {{ $u->name }}? They will be signed out straight away." @endif class="grid size-9 place-items-center rounded-lg border border-neutral-200 text-neutral-600 hover:bg-neutral-100" title="{{ $u->is_active ? 'Deactivate' : 'Reactivate' }}" aria-label="{{ $u->is_active ? 'Deactivate' : 'Reactivate' }} {{ $u->name }}"><x-icon :name="$u->is_active ? 'ban' : 'refresh'" class="size-4"/></button>
                                        <button type="button" wire:click="delete({{ $u->id }})" wire:confirm="Delete {{ $u->name }}’s account? Sales and records they created are kept." class="grid size-9 place-items-center rounded-lg border border-brand-200 text-brand-600 hover:bg-brand-50" title="Delete" aria-label="Delete {{ $u->name }}"><x-icon name="trash" class="size-4"/></button>
                                    @endunless
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-16 text-center text-neutral-400">No staff found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.modal show="showForm" :title="$editingId ? 'Edit staff member' : 'Add staff member'">
        <form wire:submit="save" class="space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Full name" for="s-name" error="form.name"><input id="s-name" wire:model="form.name" class="input @error('form.name') input-error @enderror" autocomplete="off"></x-field>
                <x-field label="E-mail (used to sign in)" for="s-email" error="form.email"><input id="s-email" type="email" wire:model="form.email" class="input @error('form.email') input-error @enderror" autocomplete="off"></x-field>
            </div>
            <fieldset>
                <legend class="label">Role</legend>
                <div class="mt-1 grid gap-2 sm:grid-cols-2">
                    @foreach ($grantable as $r)
                        <label wire:key="opt-{{ $r->id }}" class="flex cursor-pointer gap-3 rounded-2xl border border-neutral-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/50">
                            <input type="radio" wire:model="form.role_id" value="{{ $r->id }}" class="mt-1 accent-brand-600">
                            <span><span class="block text-sm font-semibold text-ink-900">{{ $r->name }}</span><span class="block text-xs text-neutral-500">{{ $r->description }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('form.role_id')<p class="mt-1.5 text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
            </fieldset>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field :label="$editingId ? 'New password' : 'Temporary password'" for="s-pass" error="form.password" :optional="(bool) $editingId" :hint="$editingId ? 'Leave blank to keep their current password.' : 'At least 10 characters with letters and numbers. Ask them to change it under Account.'">
                    <input id="s-pass" type="password" wire:model="form.password" class="input @error('form.password') input-error @enderror" autocomplete="new-password">
                </x-field>
                <label class="flex items-center gap-3 self-center rounded-2xl border border-neutral-200 p-3 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"><span><span class="block font-semibold text-ink-900">Active</span><span class="text-xs text-neutral-500">Untick to block sign-in without deleting the account.</span></span></label>
            </div>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Save changes' : 'Add staff member' }}</button></div>
        </form>
    </x-admin.modal>
</div>
