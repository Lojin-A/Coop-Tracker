<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Another service can send the language in the link (?lang=ar or ?lang=en): save it first
        if (in_array($request->query('lang'), ['en', 'ar'])) {
            $request->session()->put('locale', $request->query('lang'));
        }

        // Use the language saved in the session, or the default one from APP_LOCALE
        app()->setLocale(session('locale', config('app.locale')));

        return $next($request);
    }
}