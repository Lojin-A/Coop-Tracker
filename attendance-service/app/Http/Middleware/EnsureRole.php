<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Restricts a route to one or more roles. Must run after 'auth.token'
     * Usage: Route::middleware('role:student') or ->middleware('role:supervisor,coordinator')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->attributes->get('auth_user')['role'] ?? null;

        if (! in_array($role, $roles, true)) {
            return response()->json(['message' => 'Forbidden for this role'], 403);
        }

        return $next($request);
    }
}
