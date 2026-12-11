<div class="grid max-w-5xl gap-6 lg:grid-cols-2">
    <form wire:submit="saveProfile" class="card space-y-5 p-6">
        <h2 class="font-display font-bold text-ink-900">Profile</h2>
        <x-field label="Name" for="name"><input id="name" wire:model="name" class="input @error('name') input-error @enderror"></x-field>
        <x-field label="Email" for="email"><input id="email" type="email" wire:model="email" class="input @error('email') input-error @enderror"></x-field>
        <button class="btn-dark btn-sm">Save profile</button>
    </form>

    <form wire:submit="savePassword" class="card space-y-5 p-6">
        <h2 class="font-display font-bold text-ink-900">Change password</h2>
        <x-field label="Current password" for="current_password"><input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" class="input @error('current_password') input-error @enderror"></x-field>
        <x-field label="New password" for="password" hint="At least 10 characters with letters and numbers."><input id="password" type="password" wire:model="password" autocomplete="new-password" class="input @error('password') input-error @enderror"></x-field>
        <x-field label="Confirm new password" for="password_confirmation"><input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="input"></x-field>
        <button class="btn-dark btn-sm">Update password</button>
    </form>

    <div class="card flex flex-wrap items-center gap-4 p-6 lg:col-span-2">
        <span class="grid size-11 place-items-center rounded-2xl bg-amber-100 text-amber-700"><x-icon name="shield" class="size-5"/></span>
        <div class="flex-1">
            <h2 class="font-display font-bold text-ink-900">Your role: {{ $role->name }}</h2>
            <p class="text-sm text-neutral-500">{{ $role->is_system ? 'Full access to everything.' : collect($role->effectivePermissions())->map(fn ($p) => \App\Support\Permissions::label($p))->implode(' · ') }}</p>
        </div>
        @can('staff.manage')<a href="{{ route('admin.staff') }}" wire:navigate class="btn-ghost"><x-icon name="users" class="size-4"/>Manage staff & roles</a>@endcan
    </div>
</div>
