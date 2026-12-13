<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Services\AuthServiceClient;
use App\Services\AttendanceServiceClient;
use Illuminate\Http\Request;

class EvaluationController extends Controller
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
     * Only a supervisor, and only for his own placements.
     */
    private function onlyMySupervisor(int $placementId, AuthServiceClient $auth): void
    {
        if (session('user.role') !== 'supervisor') {
            abort(403, 'Only supervisors can manage evaluations.');
        }

        if (! in_array($placementId, $auth->placementIds())) {
            abort(403, 'This student is not under your supervision.');
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AuthServiceClient $auth)
    {
        $placementIds = $this->allowedPlacementIds($auth);

        $evaluations = Evaluation::whereIn('placement_id', $placementIds)->get()->keyBy('placement_id');

        return view('evaluations.index', [
            'placementIds' => $placementIds,
            'evaluations'  => $evaluations,
            'placements'   => $auth->placementsById(), // student_name, company_name (optional in the view)
            'page'         => 'evaluations',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(AuthServiceClient $auth, AttendanceServiceClient $attendance, $placement)
    {
        $this->onlyMySupervisor((int) $placement, $auth);

        return view('evaluations.form', [
            'placementId'   => $placement,
            'studentName'   => $auth->placement((int) $placement)['student_name'] ?? null,
            'evaluation'    => null,   // null = new evaluation
            'approvedHours' => $attendance->approvedHours((int) $placement),
            'page'          => 'evaluations',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, AuthServiceClient $auth)
    {
        $this->onlyMySupervisor((int) $request->input('placement_id'), $auth);

        $data = $request->validate([
            'placement_id'     => 'required|integer|unique:evaluations,placement_id', // one evaluation per placement
            'technical_skills' => 'required|integer|min:1|max:5',
            'teamwork'         => 'required|integer|min:1|max:5',
            'communication'    => 'required|integer|min:1|max:5',
            'punctuality'      => 'required|integer|min:1|max:5',
            'initiative'       => 'required|integer|min:1|max:5',
            'comments'         => 'nullable|string',
        ]);

        $data['total'] = $data['technical_skills'] + $data['teamwork'] + $data['communication']
                    + $data['punctuality'] + $data['initiative'];
        $data['status'] = $request->input('action') == 'submit' ? 'submitted' : 'draft';

        Evaluation::create($data);
        return redirect('/evaluations');
    }

    /**
     * Display the specified resource.
     */
    public function show(AuthServiceClient $auth, $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        $role = session('user.role');

        if ($role === 'student') {
            if ((int) $evaluation->placement_id !== (int) session('user.placement_id')
                || $evaluation->status !== 'submitted') {
                abort(403);
            }
        } elseif ($role === 'supervisor') {
            if (! in_array((int) $evaluation->placement_id, $auth->placementIds())) {
                abort(403);
            }
        }
        // coordinator sees all

        return view('evaluations.show', [
            'evaluation'  => $evaluation,
            'studentName' => $role === 'student' ? null : ($auth->placement((int) $evaluation->placement_id)['student_name'] ?? null),
            'page'        => 'evaluations',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AuthServiceClient $auth, AttendanceServiceClient $attendance, $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        $this->onlyMySupervisor($evaluation->placement_id, $auth);

        if ($evaluation->status == 'submitted') abort(403); // locked after submission

        return view('evaluations.form', [
            'placementId'   => $evaluation->placement_id,
            'studentName'   => $auth->placement((int) $evaluation->placement_id)['student_name'] ?? null,
            'evaluation'    => $evaluation,   // not null = edit mode
            'approvedHours' => $attendance->approvedHours($evaluation->placement_id),
            'page'          => 'evaluations',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AuthServiceClient $auth, $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        $this->onlyMySupervisor($evaluation->placement_id, $auth);

        if ($evaluation->status == 'submitted') abort(403); // locked after submission

        $data = $request->validate([
            'technical_skills' => 'required|integer|min:1|max:5',
            'teamwork'         => 'required|integer|min:1|max:5',
            'communication'    => 'required|integer|min:1|max:5',
            'punctuality'      => 'required|integer|min:1|max:5',
            'initiative'       => 'required|integer|min:1|max:5',
            'comments'         => 'nullable|string',
        ]);

        $data['total'] = $data['technical_skills'] + $data['teamwork'] + $data['communication']
                    + $data['punctuality'] + $data['initiative'];
        $data['status'] = $request->input('action') == 'submit' ? 'submitted' : 'draft';

        $evaluation->update($data);
        return redirect('/evaluations/'.$id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Evaluation $evaluation)
    {
        //
    }
}
