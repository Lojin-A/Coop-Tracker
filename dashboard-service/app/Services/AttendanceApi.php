<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AttendanceApi
{
    private $auth;

    public function __construct(AuthApi $auth)
    {
        $this->auth = $auth;
    }

    public function stats()
    {
        return $this->get('/api/stats/attendance');
    }

    public function hours()
    {
        return $this->get('/api/stats/hours');
    }
        public function hoursFor($id)
    {
        return $this->get('/api/placements/' . $id . '/hours');
    }

    private function get($path)
    {
        $token = $this->auth->token();

        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withToken($token)
                ->get(config('services.attendance.url') . $path);

            if ($response->successful()) {
                return $response->json();
            }
                } catch (\Exception $e) {
            Log::warning('attendance service unreachable: ' . $e->getMessage());
        }

        return null;
    }
}