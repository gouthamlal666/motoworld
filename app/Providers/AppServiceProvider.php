<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAdmin;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Role-based access: one Gate ability per permission (@can, can: middleware, $user->can()).
        Gate::before(fn (User $user) => $user->isOwner() ? true : null);
        foreach ([...Permissions::all(), 'owner'] as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }

        // Re-run the admin check on every Livewire request, so a deactivated user is cut off immediately.
        Livewire::addPersistentMiddleware([EnsureAdmin::class]);

        // Deny-by-default guard on every Livewire action in the admin (see Permissions::COMPONENTS).
        \Livewire\on('call', function ($component, string $method) {
            $permission = Permissions::forAction($component, $method);
            if ($permission !== null && ! auth()->user()?->hasPermission($permission)) {
                throw new AuthorizationException('Your role does not allow this action.');
            }
        });
    }
}
