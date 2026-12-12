<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class VerifyAuthToken
{
    /**
     * Checks the request's bearer token against Jana's Auth & Placements
     * service (GET /api/me) and attaches the result — the logged-in user's
     * id, name, role and placement_id — to the request for the controller
     * to use. Rejects with 401 if there's no token or the token is invalid.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'No token provided'], 401);
        }

        $response = Http::withToken($token)
            ->timeout(30)
            ->get(config('services.auth_placements.url') . '/api/me');

        if ($response->failed()) {
            return response()->json(['message' => 'Invalid or expired token'], 401);
        }

        // Available to controllers as $request->attributes->get('auth_user').
        $request->attributes->set('auth_user', $response->json());

        return $next($request);
    }
}
