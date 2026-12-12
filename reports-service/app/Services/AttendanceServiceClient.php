<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only place in reports-service that talks to Lojin's attendance-service.
 * Returns null on any failure, so the page still works if her service is down.
 */
class AttendanceServiceClient
{
    /** GET /api/placements/{id}/hours -> approved_hours (approved records only) */
    public function approvedHours(int $placementId, ?string $token = null): ?float
    {
        $token = $token ?? session('token');
        if (! $token) {
            return null;
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.attendance_service.url'), '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->get("/api/placements/{$placementId}/hours");
        } catch (ConnectionException $e) {
            Log::warning('attendance-service unreachable', ['error' => $e->getMessage()]);
            return null;
        }

        if (! $response->successful()) {
            Log::info("attendance-service returned {$response->status()} for placement {$placementId}");
            return null;
        }

        return (float) $response->json('approved_hours');
    }
}
