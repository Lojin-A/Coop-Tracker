<?php

namespace App\Http\Controllers;

use App\Models\WeeklyReport;
use App\Http\Resources\WeeklyReportResource;
use App\Services\AuthServiceClient;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportApiController extends Controller
{
    /** Role of the caller, set by the auth.token middleware */
    private function role(Request $request): ?string
    {
        return $request->attributes->get('auth_user')['role'] ?? null;
    }

    /** 403 unless the caller may see this placement (the coordinator sees all) */
    private function checkPlacement(int $id, Request $request, AuthServiceClient $auth): void
    {
        if ($this->role($request) === 'coordinator') {
            return;
        }

        if (! in_array($id, $auth->placementIds())) {
            abort(403, 'This placement is not yours.');
        }
    }

    // GET /api/reports  or  /api/reports?status=submitted
    public function index(Request $request, AuthServiceClient $auth)
    {
        $query = WeeklyReport::orderBy('updated_at', 'desc');

        if ($this->role($request) !== 'coordinator') {
            $query->whereIn('placement_id', $auth->placementIds());
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        return WeeklyReportResource::collection($query->get());
    }

    // GET /api/reports/late
    // A week is late when it has ended (the next week started) and its report
    // is missing or still a draft. changes_requested is NOT late (already reviewed).
    public function late(AuthServiceClient $auth)
    {
        // Placements from Jana's service, already filtered by the caller's role
        $placements = $auth->placements();

        // My reports for those placements, looked up by "placement-week"
        $reports = WeeklyReport::whereIn('placement_id', array_column($placements, 'id'))->get();
        $statusOf = [];
        foreach ($reports as $r) {
            $statusOf[$r->placement_id.'-'.$r->week_no] = $r->status;
        }

        $today = Carbon::today();
        $late  = [];

        foreach ($placements as $p) {
            $start = Carbon::parse($p['start_date'])->startOfDay();

            for ($w = 1; $w <= $p['required_weeks']; $w++) {
                $weekEnd = $start->copy()->addDays($w * 7 - 1); // last day of week w (Saturday)

                if ($today->lte($weekEnd)) {
                    break; // this week is not over yet, so neither are the ones after it
                }

                $status = $statusOf[$p['id'].'-'.$w] ?? 'missing';

                if ($status === 'missing' || $status === 'draft') {
                    $late[] = [
                        'placement_id' => $p['id'],
                        'student_name' => $p['student_name'],
                        'company_name' => $p['company_name'],
                        'week_no'      => $w,
                        'status'       => $status,
                        'days_late'    => (int) $weekEnd->diffInDays($today),
                    ];
                }
            }
        }

        // Most late first
        usort($late, fn ($a, $b) => $b['days_late'] <=> $a['days_late']);

        return response()->json(['data' => $late]);
    }

    // GET /api/placements/{id}/reports
    public function byPlacement(Request $request, AuthServiceClient $auth, $id)
    {
        $this->checkPlacement((int) $id, $request, $auth);

        $reports = WeeklyReport::where('placement_id', $id)
            ->orderBy('week_no')
            ->get();

        return WeeklyReportResource::collection($reports);
    }
}
