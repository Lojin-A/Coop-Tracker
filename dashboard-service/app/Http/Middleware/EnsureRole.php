<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, $role)
    {
        $user = $request->session()->get('user');

        if (($user['role'] ?? null) !== $role) {
            return redirect('/');
        }

        return $next($request);
    }
}