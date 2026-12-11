<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const OWNER = 'owner';

    protected $fillable = ['name', 'slug', 'description', 'permissions', 'is_system'];

    protected function casts(): array
    {
        return ['permissions' => 'array', 'is_system' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isOwner(): bool
    {
        return $this->slug === self::OWNER;
    }

    public function grants(string $permission): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return (bool) array_intersect(Permissions::satisfying($permission), $this->permissions ?? []);
    }

    /** Effective permission list (Owner = everything). */
    public function effectivePermissions(): array
    {
        return $this->isOwner() ? Permissions::all() : Permissions::normalise($this->permissions ?? []);
    }

    public static function owner(): self
    {
        return static::where('slug', self::OWNER)->firstOrFail();
    }
}
