<?php

namespace App\Http\Middleware;

use App\Services\AuthServiceClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAuthToken
{
    /**
     * Checks the bearer token with Jana's auth-service (GET /api/me).
     * No token or an invalid one -> 401. Otherwise the user is attached to the request
     * and the same AuthServiceClient (with this token) is given to the controller.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['message' => 'Token required'], 401);
        }

        $auth = AuthServiceClient::withToken($token);
        $me   = $auth->me();

        if (! $me) {
            return response()->json(['message' => 'Invalid or expired token'], 401);
        }

        $request->attributes->set('auth_user', $me);
        app()->instance(AuthServiceClient::class, $auth); // controllers get the client with THIS token

        return $next($request);
    }
}
