<?php

namespace App\Http\Middleware;

use App\Services\AuthApi;
use Closure;
use Illuminate\Http\Request;

class McpAuth
{
    public function handle(Request $request, Closure $next)
    {
        // 1. only a caller holding the shared key may use these endpoints
        if ($request->header('X-MCP-Key') !== config('services.mcp.key')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // 2. there is no signed-in user here, so use the service account token
        $request->session()->put('token', app(AuthApi::class)->token());

        return $next($request);
    }
}
