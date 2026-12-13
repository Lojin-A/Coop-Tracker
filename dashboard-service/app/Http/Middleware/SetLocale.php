<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        // a service that links to us can pass ?lang=ar
        if (in_array($request->query('lang'), ['en', 'ar'])) {
            $request->session()->put('locale', $request->query('lang'));
        }
        if (in_array($request->query('lang'), ['en', 'ar'])) {
    $request->session()->put('locale', $request->query('lang'));
}

        App::setLocale($request->session()->get('locale', 'en'));

        return $next($request);
    }
}