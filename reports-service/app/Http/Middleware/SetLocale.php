<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // A link from a teammate's service can carry ?lang=en or ?lang=ar
        if (in_array($request->query('lang'), ['en', 'ar'])) {
            session(['locale' => $request->query('lang')]);
        }

        App::setLocale(session('locale', 'en'));
        return $next($request);
    }
}
