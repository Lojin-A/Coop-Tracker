<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    
     // Keeps the chosen language consistent as the user moves between services
     
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->query('lang'), ['en', 'ar'])) {
            $request->session()->put('locale', $request->query('lang'));
        }

        app()->setLocale(session('locale', 'en'));

        return $next($request);
    }
}
