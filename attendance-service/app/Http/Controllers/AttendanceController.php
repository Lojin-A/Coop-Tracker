<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AttendanceController extends Controller
{
    // POST /api/check-in
    // Checks in the logged-in student's own placement. placement_id comes
    // from the verified token, never from user input.
    public function checkIn(Request $request)
    {
        $placementId = $request->attributes->get('auth_user')['placement_id'] ?? null;

        if (! $placementId) {
            return response()->json(['message' => 'No placement found for this account'], 422);
        }

        $today = now()->toDateString();

        $existing = Attendance::where('placement_id', $placementId)
            ->where('date', $today)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Already checked in today'], 422);
        }

        $attendance = Attendance::create([
            'placement_id' => $placementId,
            'date' => $today,
            'check_in' => now()->format('H:i:s'),
            'status' => 'pending',
        ]);

        return response()->json($attendance, 201);
    }

    // POST /api/check-out
    // Checks out the logged-in student's own placement. placement_id comes
    // from the verified token, never from user input.
    public function checkOut(Request $request)
    {
        $placementId = $request->attributes->get('auth_user')['placement_id'] ?? null;

        if (! $placementId) {
            return response()->json(['message' => 'No placement found for this account'], 422);
        }

        $today = now()->toDateString();

        $attendance = Attendance::where('placement_id', $placementId)
            ->where('date', $today)
            ->first();

        if (!$attendance) {
            return response()->json(['message' => 'No check-in found for today'], 404);
        }

        if ($attendance->check_out) {
            return response()->json(['message' => 'Already checked out today'], 422);
        }

        $checkOutTime = now()->format('H:i:s');
        $checkIn = Carbon::parse($attendance->date . ' ' . $attendance->check_in);
        $checkOut = Carbon::parse($attendance->date . ' ' . $checkOutTime);

        $attendance->check_out = $checkOutTime;
        $attendance->hours = round($checkIn->diffInMinutes($checkOut) / 60, 2);
        $attendance->save();

        return response()->json($attendance, 200);
    }

    // GET /api/attendance
    // Returns the logged-in student's own attendance records. The
    // placement_id comes from the verified token (set by VerifyAuthToken),
    // never from user input, so a student can only ever see their own data.
    public function myAttendance(Request $request)
    {
        $placementId = $request->attributes->get('auth_user')['placement_id'] ?? null;

        if (! $placementId) {
            return response()->json(['message' => 'No placement found for this account'], 422);
        }

        $records = Attendance::where('placement_id', $placementId)
            ->orderByDesc('date')
            ->get();

        return response()->json($records, 200);
    }

    // GET /api/placements/{id}/attendance
    public function forPlacement(Request $request, $id)
    {
        if ($deny = $this->denyUnlessOwnPlacement($request, $id)) {
            return $deny;
        }

        $records = Attendance::where('placement_id', $id)
            ->orderByDesc('date')
            ->get();

        return response()->json($records, 200);
    }

    // PUT /api/attendance/{id}
    // Supervisor-only (enforced by the 'role' middleware on the route).
    // Also confirms this supervisor actually owns the student's placement,
    // by asking Jana's GET /api/placements/{id} with the same token — that
    // endpoint already returns 403 on its own if this supervisor doesn't
    // own the placement, so we just forward that result.
    public function updateStatus(Request $request, $id)
    {
        $attendance = Attendance::find($id);

        if (!$attendance) {
            return response()->json(['message' => 'Attendance record not found'], 404);
        }

        if ($deny = $this->denyUnlessOwnPlacement($request, $attendance->placement_id)) {
            return $deny;
        }

        $data = $request->validate([
            'status' => 'required|in:approved,absent',
        ]);

        $attendance->status = $data['status'];
        $attendance->save();

        return response()->json($attendance, 200);
    }

    // GET /api/placements/{id}/hours
    // Open to student + supervisor + coordinator (the PWA needs this so a
    // student can see their own hours). A student may only ever request
    // their own placement_id, taken from their verified token — not anyone
    // else's, even though the id is in the URL.
    public function hoursForPlacement(Request $request, $id)
    {
        if ($deny = $this->denyUnlessOwnPlacement($request, $id)) {
            return $deny;
        }

        $approvedHours = Attendance::where('placement_id', $id)
            ->where('status', 'approved')
            ->sum('hours');

        $approvedDays = Attendance::where('placement_id', $id)
            ->where('status', 'approved')
            ->count();

        $absentDays = Attendance::where('placement_id', $id)
            ->where('status', 'absent')
            ->count();

        return response()->json([
            'placement_id' => (int) $id,
            'approved_hours' => $approvedHours,
            'approved_days' => $approvedDays,
            'absent_days' => $absentDays,
        ], 200);
    }

    // Web page: supervisor's approval list, scoped to that supervisor's
    // own students via the real logged-in session (coordinator sees
    // everyone — full read access, same as the API).
    public function supervisorView(Request $request)
    {
        app()->setLocale(session('locale', 'en'));

        $role = session('user')['role'] ?? null;
        abort_unless(in_array($role, ['supervisor', 'coordinator']), 403);

        $activeStatus = $request->query('status', 'pending');
        if (!in_array($activeStatus, ['pending', 'approved', 'absent'])) {
            $activeStatus = 'pending';
        }

        $placementIds = null;
        $studentNames = [];

        // Jana's placement resources already carry the student's name
        // (PlacementResource::student_name), so we fetch them anyway to
        // show "Sara Khan" instead of a bare placement id in the table.
        if ($role === 'supervisor') {
            $placements = Http::withToken(session('token'))
                ->get(config('services.auth_placements.url') . '/api/supervisors/' . session('user')['id'] . '/placements');

            $rows = collect($placements->json('data') ?? $placements->json());
            $placementIds = $rows->pluck('id');
            $studentNames = $rows->pluck('student_name', 'id');
        } else {
            // Coordinator: no placement filter (sees everyone), but still
            // needs every active placement's name for the same table.
            $placements = Http::withToken(session('token'))
                ->get(config('services.auth_placements.url') . '/api/placements');

            $rows = collect($placements->json('data') ?? $placements->json());
            $studentNames = $rows->pluck('student_name', 'id');
        }

        // Student + week filters for the two dropdowns above the table.
        // "student" is a placement_id (the dropdown is keyed by placement,
        // same as everywhere else in this service); "week" is relative to
        // today rather than a fixed calendar week, so it stays meaningful
        // without a separate list of which weeks have data.
        $selectedPlacement = $request->query('student');
        $week = $request->query('week');

        $baseQuery = function () use ($placementIds, $selectedPlacement, $week) {
            $query = $placementIds === null
                ? Attendance::query()
                : Attendance::whereIn('placement_id', $placementIds);

            if ($selectedPlacement) {
                $query->where('placement_id', $selectedPlacement);
            }

            if ($week === 'this') {
                $query->whereBetween('date', [
                    Carbon::now()->startOfWeek(Carbon::SUNDAY)->toDateString(),
                    Carbon::now()->endOfWeek(Carbon::SATURDAY)->toDateString(),
                ]);
            } elseif ($week === 'last') {
                $query->whereBetween('date', [
                    Carbon::now()->subWeek()->startOfWeek(Carbon::SUNDAY)->toDateString(),
                    Carbon::now()->subWeek()->endOfWeek(Carbon::SATURDAY)->toDateString(),
                ]);
            }

            return $query;
        };

        $attendances = $baseQuery()
            ->where('status', $activeStatus)
            ->orderByDesc('date')
            ->get();

        return view('attendance.supervisor', [
            'pendingCount' => $baseQuery()->where('status', 'pending')->count(),
            'approvedCount' => $baseQuery()->where('status', 'approved')->count(),
            'absentCount' => $baseQuery()->where('status', 'absent')->count(),
            'attendances' => $attendances,
            'activeStatus' => $activeStatus,
            'editId' => $request->query('edit'),
            'studentNames' => $studentNames,
            'selectedPlacement' => $selectedPlacement,
            'week' => $week,
        ]);
    }

    // Web form: supervisor approves, marks absent, or edits a previous
    // decision. Confirms ownership the same way the API does, via Jana's
    // GET /api/placements/{id}.
    public function webUpdateStatus(Request $request, $id)
    {
        abort_unless((session('user')['role'] ?? null) === 'supervisor', 403);

        $attendance = Attendance::findOrFail($id);

        $check = Http::withToken(session('token'))
            ->get(config('services.auth_placements.url') . '/api/placements/' . $attendance->placement_id);

        abort_if($check->failed(), 403, 'Not your student');

        $data = $request->validate([
            'status' => 'required|in:approved,absent',
        ]);

        $attendance->status = $data['status'];
        $attendance->save();

        return redirect('/attendance/supervisor?status=' . $request->query('status', 'pending'));
    }

    // Web form: student submits or edits an excuse for an absent day, with an
    // optional supporting file (e.g. a sick-leave note). Works for any past or
    // current day, as long as that day is still marked absent.
    public function submitExcuse(Request $request, $id)
    {
        abort_unless((session('user')['role'] ?? null) === 'student', 403);

        $attendance = Attendance::findOrFail($id);

        abort_unless((int) $attendance->placement_id === (int) session('user')['placement_id'], 403);

        if ($attendance->status !== 'absent') {
            return redirect()->back();
        }

        $data = $request->validate([
            'excuse' => 'required|string|max:1000',
            'excuse_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $attendance->excuse = $data['excuse'];

        if ($request->hasFile('excuse_file')) {
            $attendance->excuse_file = $request->file('excuse_file')->store('excuses', 'public');
        }

        $attendance->save();

        // Plain student page (no "edit_excuse" in the URL), so the inline
        // edit form closes instead of reopening itself.
        return redirect('/attendance/student')->with('excuse_submitted', true);
    }

    // Web page: a student's own attendance. placement_id comes from the
    // real logged-in session (set by /auth/callback), never from the URL.
    public function studentView(Request $request)
    {
        app()->setLocale(session('locale', 'en'));

        abort_unless((session('user')['role'] ?? null) === 'student', 403);

        $placementId = session('user')['placement_id'];

        $attendances = Attendance::where('placement_id', $placementId)
            ->orderByDesc('date')
            ->get();

        $today = Attendance::where('placement_id', $placementId)
            ->where('date', now()->toDateString())
            ->first();

        return view('attendance.student', [
            'approvedDays' => Attendance::where('placement_id', $placementId)->where('status', 'approved')->count(),
            'pendingCount' => Attendance::where('placement_id', $placementId)->where('status', 'pending')->count(),
            'attendances' => $attendances,
            'today' => $today,
            'editExcuseId' => $request->query('edit_excuse'),
        ]);
    }

    // Web form: student checks in for today. placement_id comes from the
    // real logged-in session, same as studentView().
    public function webCheckIn(Request $request)
    {
        abort_unless((session('user')['role'] ?? null) === 'student', 403);

        $placementId = session('user')['placement_id'];
        $today = now()->toDateString();

        $existing = Attendance::where('placement_id', $placementId)
            ->where('date', $today)
            ->first();

        if (!$existing) {
            Attendance::create([
                'placement_id' => $placementId,
                'date' => $today,
                'check_in' => now()->format('H:i:s'),
                'status' => 'pending',
            ]);
        }

        return redirect('/attendance/student');
    }

    // Web form: student checks out of today's record. Same session-based
    // placement_id as webCheckIn() above.
    public function webCheckOut(Request $request)
    {
        abort_unless((session('user')['role'] ?? null) === 'student', 403);

        $placementId = session('user')['placement_id'];
        $today = now()->toDateString();

        $attendance = Attendance::where('placement_id', $placementId)
            ->where('date', $today)
            ->first();

        if ($attendance && !$attendance->check_out) {
            $checkOutTime = now()->format('H:i:s');
            $checkIn = Carbon::parse($attendance->date . ' ' . $attendance->check_in);
            $checkOut = Carbon::parse($attendance->date . ' ' . $checkOutTime);

            $attendance->check_out = $checkOutTime;
            $attendance->hours = round($checkIn->diffInMinutes($checkOut) / 60, 2);
            $attendance->save();
        }

        return redirect('/attendance/student');
    }

    // GET /api/stats/hours
    // Batch endpoint for the coordinator dashboard (requested by Shahad):
    // approved hours for every placement in one call, instead of one
    // request per student.
    public function hoursSummary()
    {
        $summary = Attendance::selectRaw('placement_id, SUM(hours) as approved_hours')
            ->where('status', 'approved')
            ->groupBy('placement_id')
            ->get()
            ->map(fn ($row) => [
                'placement_id' => (int) $row->placement_id,
                'approved_hours' => (float) $row->approved_hours,
            ]);

        return response()->json($summary, 200);
    }

    // Shared ownership check for any route that reads one placement's data
    // (forPlacement, hoursForPlacement, updateStatus). A coordinator is
    // always allowed (full read access). A student may only ever touch
    // their own placement, from their verified token. A supervisor's
    // ownership is confirmed by asking Jana's own GET /api/placements/{id}
    // (which already 403s if this supervisor doesn't own that placement) —
    // so Attendance never has to duplicate "who owns which placement"
    // itself, that stays Jana's responsibility.
    // Returns a 403 JsonResponse to return immediately, or null if allowed.
    private function denyUnlessOwnPlacement(Request $request, $placementId)
    {
        $authUser = $request->attributes->get('auth_user');
        $role = $authUser['role'] ?? null;

        if ($role === 'coordinator') {
            return null;
        }

        if ($role === 'student') {
            return (int) $placementId === (int) ($authUser['placement_id'] ?? 0)
                ? null
                : response()->json(['message' => 'Not your placement'], 403);
        }

        if ($role === 'supervisor') {
            $check = Http::withToken($request->bearerToken())
                ->get(config('services.auth_placements.url') . '/api/placements/' . $placementId);

            return $check->failed()
                ? response()->json(['message' => 'Not your student'], 403)
                : null;
        }

        return response()->json(['message' => 'Forbidden for this role'], 403);
    }

    // GET /api/stats/attendance
    public function stats()
    {
        $pendingCount = Attendance::where('status', 'pending')->count();

        $hoursThisWeek = Attendance::where('status', 'approved')
            ->whereBetween('date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])
            ->sum('hours');

        return response()->json([
            'pending_count' => $pendingCount,
            'hours_this_week' => $hoursThisWeek,
        ], 200);
    }
}
