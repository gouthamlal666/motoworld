<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_active', 'last_login_at', 'created_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use Notifiable;

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    /** Active users with a role — i.e. people who can sign in to the admin. */
    public function scopeStaff(Builder $q): Builder
    {
        return $q->where('is_active', true)->whereNotNull('role_id');
    }

    public function isStaff(): bool
    {
        return $this->is_active && $this->role_id !== null && $this->role !== null;
    }

    public function isOwner(): bool
    {
        return $this->isStaff() && $this->role->isOwner();
    }

    public function hasPermission(string $permission): bool
    {
        if ($permission === 'owner') {
            return $this->isOwner();
        }

        return $this->isStaff() && $this->role->grants($permission);
    }

    /** May this user hand out every permission of $role? Prevents privilege escalation. */
    public function canGrantRole(Role $role): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return ! $role->isOwner() && collect($role->effectivePermissions())->every(fn ($p) => $this->hasPermission($p));
    }
}
