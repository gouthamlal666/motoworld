<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signed in, active, and holding a role. Per-page permissions are checked by `can:` route middleware. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('admin.login'));
        }
        if (! Auth::user()->isStaff()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('toast', ['message' => 'Your account does not have admin access. Please speak to the owner.', 'type' => 'error']);
        }

        return $next($request);
    }
}
