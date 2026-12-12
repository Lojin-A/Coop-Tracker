<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Http\Resources\EvaluationResource;
use App\Services\AuthServiceClient;
use Illuminate\Http\Request;

class EvaluationApiController extends Controller
{
    // GET /api/placements/{id}/evaluation
    public function byPlacement(Request $request, AuthServiceClient $auth, $id)
    {
        $role = $request->attributes->get('auth_user')['role'] ?? null;

        if ($role !== 'coordinator' && ! in_array((int) $id, $auth->placementIds())) {
            abort(403, 'This placement is not yours.');
        }

        $evaluation = Evaluation::where('placement_id', $id)->first();

        if (! $evaluation) {
            return response()->json(['message' => 'Evaluation not found'], 404);
        }

        return new EvaluationResource($evaluation);
    }
}
