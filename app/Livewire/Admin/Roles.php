<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Roles & permissions')]
class Roles extends Component
{
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    /** @var list<string> */
    public array $permissions = [];

    public function create(?int $copyFrom = null): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $source = $copyFrom ? Role::findOrFail($copyFrom) : null;
        $this->name = $source ? $source->name.' (copy)' : '';
        $this->description = (string) $source?->description;
        $this->permissions = $source ? $this->grantableOnly($source->effectivePermissions()) : [];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $role = Role::findOrFail($id);
        abort_if($role->is_system, 403, 'The Owner role always has full access.');
        $this->guardRole($role);
        $this->resetValidation();
        $this->editingId = $id;
        $this->name = $role->name;
        $this->description = (string) $role->description;
        $this->permissions = $role->effectivePermissions();
        $this->showForm = true;
    }

    public function save(): void
    {
        $role = $this->editingId ? Role::findOrFail($this->editingId) : null;
        abort_if($role?->is_system, 403);
        if ($role) {
            $this->guardRole($role);
        }

        $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => 'nullable|string|max:255',
            'permissions' => 'array',
            'permissions.*' => Rule::in(Permissions::all()),
        ]);

        $perms = Permissions::normalise($this->permissions);
        if (! $perms) {
            throw ValidationException::withMessages(['permissions' => 'Pick at least one permission.']);
        }
        $missing = array_diff($perms, $this->grantableOnly($perms));
        if ($missing) {
            throw ValidationException::withMessages(['permissions' => 'You can’t grant permissions you don’t have: '.implode(', ', array_map([Permissions::class, 'label'], $missing)).'.']);
        }

        $attrs = ['name' => trim($this->name), 'description' => trim($this->description) ?: null, 'permissions' => $perms];
        if ($role) {
            $role->update($attrs);
        } else {
            $slug = Str::slug($this->name) ?: 'role';
            $base = $slug;
            for ($i = 2; Role::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            Role::create($attrs + ['slug' => $slug]);
        }

        $this->showForm = false;
        $this->dispatch('toast', message: $role ? 'Role updated — changes apply immediately.' : 'Role created. Assign it from Staff.');
    }

    public function delete(int $id): void
    {
        $role = Role::withCount('users')->findOrFail($id);
        abort_if($role->is_system, 403);
        $this->guardRole($role);
        if ($role->users_count > 0) {
            $this->dispatch('toast', message: "Move the {$role->users_count} staff ".Str::plural('member', $role->users_count).' on this role first.', type: 'error');

            return;
        }
        $role->delete();
        $this->dispatch('toast', message: 'Role deleted.');
    }

    private function guardRole(Role $role): void
    {
        abort_unless(Auth::user()->canGrantRole($role), 403, 'This role has permissions you don’t have.');
    }

    private function grantableOnly(array $perms): array
    {
        return array_values(array_filter($perms, fn ($p) => Auth::user()->hasPermission($p)));
    }

    public function render()
    {
        return view('livewire.admin.roles', [
            'roles' => Role::withCount(['users', 'users as active_count' => fn ($q) => $q->where('is_active', true)])->orderByDesc('is_system')->orderBy('name')->get(),
            'groups' => Permissions::GROUPS,
            'total' => count(Permissions::all()),
        ]);
    }
}
