<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Staff')]
class Staff extends Component
{
    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $role = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    private function blank(): array
    {
        return ['name' => '', 'email' => '', 'role_id' => '', 'is_active' => true, 'password' => ''];
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = $this->blank();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $u = User::findOrFail($id);
        $this->guardTarget($u);
        $this->editingId = $id;
        $this->form = ['name' => $u->name, 'email' => $u->email, 'role_id' => (string) $u->role_id, 'is_active' => (bool) $u->is_active, 'password' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        $me = Auth::user();
        $user = $this->editingId ? User::findOrFail($this->editingId) : null;
        if ($user) {
            $this->guardTarget($user);
        }

        $data = $this->validate([
            'form.name' => 'required|string|max:100',
            'form.email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'form.role_id' => ['required', Rule::exists('roles', 'id')],
            'form.is_active' => 'boolean',
            'form.password' => [$user ? 'nullable' : 'required', Password::min(10)->letters()->numbers()],
        ], [], ['form.role_id' => 'role', 'form.password' => 'password'])['form'];

        $role = Role::findOrFail($data['role_id']);
        if (! $me->canGrantRole($role)) {
            throw ValidationException::withMessages(['form.role_id' => 'You can only give a role whose permissions you have yourself.']);
        }
        if ($user?->is($me) && ((int) $data['role_id'] !== $user->role_id || ! $data['is_active'])) {
            throw ValidationException::withMessages(['form.role_id' => 'You can’t change your own role or deactivate yourself — ask another owner.']);
        }

        DB::transaction(function () use ($user, $data, $role, $me) {
            if ($user) {
                $this->ensureAnotherOwnerRemains($user, $role->isOwner() && $data['is_active']);
            }
            $attrs = ['name' => $data['name'], 'email' => strtolower($data['email']), 'role_id' => $role->id, 'is_active' => $data['is_active']];
            if (filled($data['password'])) {
                $attrs['password'] = $data['password'];
            }
            $user ? $user->update($attrs) : User::create($attrs + ['created_by' => $me->id]);
        });

        $this->showForm = false;
        $this->dispatch('toast', message: $user ? 'Staff member updated.' : "{$data['name']} can now sign in as {$role->name}.");
    }

    public function toggleActive(int $id): void
    {
        $u = User::findOrFail($id);
        $this->guardTarget($u);
        abort_if($u->is(Auth::user()), 403, 'You can’t deactivate yourself.');
        DB::transaction(function () use ($u) {
            if ($u->is_active) {
                $this->ensureAnotherOwnerRemains($u, false);
            }
            $u->update(['is_active' => ! $u->is_active]);
            if (! $u->is_active) {
                DB::table('sessions')->where('user_id', $u->id)->delete(); // sign them out everywhere
            }
        });
        $this->dispatch('toast', message: $u->is_active ? "{$u->name} reactivated." : "{$u->name} deactivated and signed out.");
    }

    public function delete(int $id): void
    {
        $u = User::findOrFail($id);
        $this->guardTarget($u);
        abort_if($u->is(Auth::user()), 403, 'You can’t delete yourself.');
        DB::transaction(function () use ($u) {
            $this->ensureAnotherOwnerRemains($u, false);
            DB::table('sessions')->where('user_id', $u->id)->delete();
            $u->delete();
        });
        $this->dispatch('toast', message: 'Staff member removed. Records they created are kept.');
    }

    /** Non-owners may not touch owners, or anyone whose role they could not have granted. */
    private function guardTarget(User $u): void
    {
        $me = Auth::user();
        if ($u->role && ! $me->canGrantRole($u->role)) {
            abort(403, 'Only an owner can change this account.');
        }
    }

    /** The business must always keep at least one active owner. */
    private function ensureAnotherOwnerRemains(User $u, bool $stillOwner): void
    {
        if (! $u->isOwner() || $stillOwner) {
            return;
        }
        $others = User::staff()->where('role_id', Role::owner()->id)->whereKeyNot($u->id)->lockForUpdate()->count();
        if ($others === 0) {
            throw ValidationException::withMessages(['form.role_id' => 'There must always be at least one active owner.']);
        }
    }

    public function render()
    {
        $term = trim($this->search);
        $me = Auth::user();

        return view('livewire.admin.staff', [
            'users' => User::with('role', 'creator')
                ->when($this->role !== '', fn ($q) => $this->role === 'inactive' ? $q->where('is_active', false) : $q->where('role_id', $this->role))
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
                ->whereNotNull('role_id')->orderByDesc('is_active')->orderBy('name')->get(),
            'roles' => Role::withCount(['users' => fn ($q) => $q->where('is_active', true)])->orderByDesc('is_system')->orderBy('name')->get(),
            'grantable' => Role::orderByDesc('is_system')->orderBy('name')->get()->filter(fn ($r) => $me->canGrantRole($r)),
            'inactive' => User::whereNotNull('role_id')->where('is_active', false)->count(),
        ]);
    }
}
