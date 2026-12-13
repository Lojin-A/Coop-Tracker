<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;     

class AuthApi
{
    public function stats()
    {
        $token = $this->token();

        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withToken($token)
                ->get(config('services.auth.url') . '/api/stats/placements');

            if ($response->successful()) {
                return $response->json();
            }
                } catch (\Exception $e) {
            Log::warning('auth service unreachable: ' . $e->getMessage());
        }

        return null;
    }

    public function placements()
    {
        $token = $this->token();

        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withToken($token)
                ->get(config('services.auth.url') . '/api/placements');

            if ($response->successful()) {
                return $response->json('data', []);
            }
               } catch (\Exception $e) {
            Log::warning('auth service unreachable: ' . $e->getMessage());
        }

        return null;
    }

    public function token()
    {
        // 1. the token of the user who signed in through the auth service
        if (session('token')) {
            return session('token');
        }

        // 2. fallback: a service account, for requests with no signed-in user
        $token = Cache::get('auth_api_token');

        if ($token) {
            return $token;
        }

        try {
            $response = Http::timeout(30)
                ->post(config('services.auth.url') . '/api/login', [
                    'email'    => config('services.auth.email'),
                    'password' => config('services.auth.password'),
                ]);

            if ($response->successful()) {
                $token = $response->json('token');
                Cache::put('auth_api_token', $token, 1800);

                return $token;
            }
               } catch (\Exception $e) {
            Log::warning('auth service login failed: ' . $e->getMessage());
        }

        return null;
    }
        public function me()
    {
        $token = $this->token();

        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withToken($token)
                ->get(config('services.auth.url') . '/api/me');

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::warning('auth service unreachable: ' . $e->getMessage());
        }

        return null;
    }

    public function placement($id)
    {
        $token = $this->token();

        if (! $token || ! $id) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withToken($token)
                ->get(config('services.auth.url') . '/api/placements/' . $id);

            if ($response->successful()) {
                $json = $response->json();

                return $json['data'] ?? $json;
            }
        } catch (\Exception $e) {
            Log::warning('auth service unreachable: ' . $e->getMessage());
        }

        return null;
    }
}