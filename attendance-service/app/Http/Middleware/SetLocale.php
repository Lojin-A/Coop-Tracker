<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Keeps the chosen language consistent as the user moves between
     * services. If the incoming link carries ?lang=en/ar (every outbound
     * link to another service now carries this, same as the other
     * services do for links into ours), that becomes the new stored
     * choice for this session; otherwise we just reapply whatever was
     * already stored, defaulting to English.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->query('lang'), ['en', 'ar'])) {
            $request->session()->put('locale', $request->query('lang'));
        }

        app()->setLocale(session('locale', 'en'));

        return $next($request);
    }
}
