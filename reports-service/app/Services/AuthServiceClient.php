<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only place in reports-service that talks to Jana's auth-service.
 * All responses from auth-service are wrapped in "data", so we unwrap here.
 */
class AuthServiceClient
{
    protected string $baseUrl;
    protected ?string $token;

    /** Simple in-memory cache so we don't call /api/placements twice in one request */
    protected ?array $placementsCache = null;

    public function __construct(?string $token = null)
    {
        $this->baseUrl = rtrim((string) config('services.auth_service.url'), '/');
        $this->token   = $token ?? session('token');
    }

    /** Use a specific token (e.g. in /auth/callback before the session is filled) */
    public static function withToken(string $token): static
    {
        return new static($token);
    }

    protected function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken((string) $this->token)
            ->acceptJson()
            ->timeout(5);
    }

    /**
     * GET a path and return the "data" part, or null on any failure.
     */
    protected function get(string $path, array $query = []): ?array
    {
        if (! $this->token) {
            return null;
        }

        try {
            $response = $this->http()->get($path, $query);
        } catch (ConnectionException $e) {
            Log::warning("auth-service unreachable: {$path}", ['error' => $e->getMessage()]);
            return null;
        }

        if (! $response->successful()) {
            Log::info("auth-service returned {$response->status()} for {$path}");
            return null;
        }

        return $response->json('data') ?? $response->json();
    }

    // ---------------------------------------------------------------
    // Endpoints
    // ---------------------------------------------------------------

    /** GET /api/me  -> current user (id, name, role, placement_id ...) */
    public function me(): ?array
    {
        return $this->get('/api/me');
    }

    /**
     * GET /api/placements -> already filtered by role on Jana's side:
     * coordinator = all, supervisor = his, student = hers (active only).
     */
    public function placements(): array
    {
        if ($this->placementsCache === null) {
            $this->placementsCache = $this->get('/api/placements') ?? [];
        }

        return $this->placementsCache;
    }

    /** GET /api/placements/{id} -> null if 403/404 or service down */
    public function placement(int $id): ?array
    {
        return $this->get("/api/placements/{$id}");
    }

    /** GET /api/supervisors/{id}/placements */
    public function supervisorPlacements(int $supervisorId): array
    {
        return $this->get("/api/supervisors/{$supervisorId}/placements") ?? [];
    }

    /** GET /api/stats/placements */
    public function placementStats(): ?array
    {
        return $this->get('/api/stats/placements');
    }

    // ---------------------------------------------------------------
    // Helpers used by controllers
    // ---------------------------------------------------------------

    /** Only the IDs the current user is allowed to see, e.g. [1, 4, 7, 10, 13] */
    public function placementIds(): array
    {
        return array_map('intval', array_column($this->placements(), 'id'));
    }

    /** Placements keyed by id, handy for showing student_name / company_name in tables */
    public function placementsById(): array
    {
        return array_column($this->placements(), null, 'id');
    }
}