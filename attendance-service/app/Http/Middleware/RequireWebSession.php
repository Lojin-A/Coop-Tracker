<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireWebSession
{
    /**
     * Blocks a web page unless the user actually went through
     * /login -> Jana's real login page -> /auth/callback, which stores
     * 'token' and 'user' in the session.
     *
     * Jana's team-wide instructions said to put this check in each
     * controller's constructor via $this->middleware(...). That method no
     * longer exists on the base Controller class in Laravel 11+ (confirmed
     * — ours is a plain empty class), so this does the exact same job as
     * route middleware instead, which still works on this Laravel version.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! session('token')) {
            return redirect('/login');
        }

        return $next($request);
    }
}
