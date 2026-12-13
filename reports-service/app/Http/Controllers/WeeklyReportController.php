<?php

namespace App\Http\Controllers;

use App\Models\WeeklyReport;
use App\Services\AuthServiceClient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WeeklyReportController extends Controller
{
    /**
     * Placement IDs the current user is allowed to see.
     * student = her own, supervisor = his (from auth-service), coordinator = all (from auth-service)
     */
    private function allowedPlacementIds(AuthServiceClient $auth): array
    {
        if (session('user.role') === 'student') {
            return [(int) session('user.placement_id')];
        }

        return $auth->placementIds();
    }

    /**
     * Stop with 403 if this placement is not one of the user's placements.
     * The coordinator can see everything.
     */
    private function checkAccess(int $placementId, AuthServiceClient $auth): void
    {
        if (session('user.role') === 'coordinator') {
            return;
        }

        if (! in_array($placementId, $this->allowedPlacementIds($auth))) {
            abort(403);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AuthServiceClient $auth)
    {
        if (session('user.role') === 'coordinator') {
            $reports = WeeklyReport::query(); // coordinator sees all
        } else {
            $reports = WeeklyReport::whereIn('placement_id', $this->allowedPlacementIds($auth));
        }

        $reports = $reports->orderBy('week_no', 'desc')->paginate(10);
        return view('reports.index', [
            'reports'    => $reports,
            'placements' => session('user.role') === 'student' ? [] : $auth->placementsById(), // student names for supervisor/coordinator
            'page'       => 'reports',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (session('user.role') !== 'student') {
            abort(403, 'Only students can submit reports.');
        }

        $placementId = session('user.placement_id');

        $data = $request->validate([
            'week_no'    => ['required', 'integer', 'min:1',
                            Rule::unique('weekly_reports')->where('placement_id', $placementId)],
            'content'    => 'required|string',
            'attachment' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        if ($request->file('attachment')) {
            $data['file_path'] = $request->file('attachment')->store('reports', 'public');
        }

        $data['placement_id'] = $placementId;
        $data['status'] = $request->input('action') == 'submit' ? 'submitted' : 'draft';

        WeeklyReport::create($data);
        return redirect('/reports');
    }

    /**
     * Display the specified resource.
     */
    public function show(AuthServiceClient $auth, $id)
    {
        $report = WeeklyReport::findOrFail($id);
        $this->checkAccess($report->placement_id, $auth);

        return view('reports.show', [
            'report'      => $report,
            'studentName' => session('user.role') === 'student' ? null : ($auth->placement((int) $report->placement_id)['student_name'] ?? null),
            'page'        => 'reports',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(WeeklyReport $weeklyReport)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AuthServiceClient $auth, $id)
    {
        if (session('user.role') !== 'supervisor') {
            abort(403, 'Only supervisors can give feedback.');
        }

        $request->validate([
            'feedback' => 'required|string',
            'decision' => 'required|in:reviewed,changes_requested', // ⚠️ "in" rule outside slides
        ]);

        $report = WeeklyReport::findOrFail($id);
        $this->checkAccess($report->placement_id, $auth); // only his own students

        $report->feedback = $request->input('feedback');
        $report->status   = $request->input('decision'); // reviewed or changes_requested
        $report->save();

        return redirect('/reports/'.$id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WeeklyReport $weeklyReport)
    {
        //
    }
}
