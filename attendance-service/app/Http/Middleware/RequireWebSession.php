<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireWebSession
{
    
     // Blocks a web page unless the user actually went through
     
    public function handle(Request $request, Closure $next): Response
    {
        if (! session('token')) {
            return redirect('/login');
        }

        return $next($request);
    }
}
