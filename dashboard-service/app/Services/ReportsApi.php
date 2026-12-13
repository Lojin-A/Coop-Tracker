<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReportsApi
{
    public function late()
    {
        try {
            $response = Http::timeout(30)
                ->withToken(session('token'))
                ->get(config('services.reports.url') . '/api/reports/late');

            if ($response->successful()) {
                return $response->json('data', []);
            }
        } catch (\Exception $e) {
            Log::warning('reports service unreachable: ' . $e->getMessage());
        }

        return null;
    }
        public function reportsFor($id)
    {
        try {
            $response = Http::timeout(30)
                ->withToken(session('token'))
                ->get(config('services.reports.url') . '/api/placements/' . $id . '/reports');

            if ($response->successful()) {
                return $response->json('data', []);
            }
        } catch (\Exception $e) {
            Log::warning('reports service unreachable: ' . $e->getMessage());
        }

        return null;
    }
        public function all()
    {
        try {
            $response = Http::timeout(30)
                ->withToken(session('token'))
                ->get(config('services.reports.url') . '/api/reports');

            if ($response->successful()) {
                return $response->json('data', []);
            }
        } catch (\Exception $e) {
            Log::warning('reports service unreachable: ' . $e->getMessage());
        }

        return null;
    }
}