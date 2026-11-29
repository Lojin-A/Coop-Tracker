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
    public function forPlacement($id)
    {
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

        $placementCheck = Http::withToken($request->bearerToken())
            ->get(config('services.auth_placements.url') . '/api/placements/' . $attendance->placement_id);

        if ($placementCheck->failed()) {
            return response()->json(['message' => 'Not your student'], 403);
        }

        $data = $request->validate([
            'status' => 'required|in:approved,absent',
        ]);

        $attendance->status = $data['status'];
        $attendance->save();

        return response()->json($attendance, 200);
    }

    // GET /api/placements/{id}/hours
    public function hoursForPlacement($id)
    {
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

    // Web page: supervisor's approval list.
    // No real login exists for this page yet, so as a stand-in for testing,
    // pasting a real supervisor token from Postman as ?token=... scopes the
    // page to that supervisor's own students (via Jana's /api/me and
    // /api/supervisors/{id}/placements). Without a token, it still shows
    // everyone, same as before — this whole block goes away once a real
    // login for this page exists.
    public function supervisorView(Request $request)
    {
        app()->setLocale(session('locale', 'en'));

        $activeStatus = $request->query('status', 'pending');
        if (!in_array($activeStatus, ['pending', 'approved', 'absent'])) {
            $activeStatus = 'pending';
        }

        $placementIds = null;
        $token = $request->query('token');

        if ($token) {
            $me = Http::withToken($token)->get(config('services.auth_placements.url') . '/api/me');

            if ($me->failed() || $me->json('role') !== 'supervisor') {
                abort(403, 'Invalid supervisor token');
            }

            $placements = Http::withToken($token)
                ->get(config('services.auth_placements.url') . '/api/supervisors/' . $me->json('id') . '/placements');

            $body = $placements->json();
            $placementIds = collect($body['data'] ?? $body)->pluck('id');
        }

        $baseQuery = fn () => $placementIds === null
            ? Attendance::query()
            : Attendance::whereIn('placement_id', $placementIds);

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
            'token' => $token,
        ]);
    }

    // Web form: supervisor approves, marks absent, or edits a previous decision.
    // Redirects explicitly back to the supervisor page, carrying the
    // "token" field forward if one was passed in on the form, so the page
    // stays scoped to that supervisor instead of falling back to showing
    // everyone.
    public function webUpdateStatus(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        $data = $request->validate([
            'status' => 'required|in:approved,absent',
        ]);

        $attendance->status = $data['status'];
        $attendance->save();

        $query = ['status' => $request->query('status', 'pending')];
        if ($request->filled('token')) {
            $query['token'] = $request->input('token');
        }

        return redirect('/attendance/supervisor?' . http_build_query($query));
    }

    // Web form: student submits or edits an excuse for an absent day, with an
    // optional supporting file (e.g. a sick-leave note). Works for any past or
    // current day, as long as that day is still marked absent.
    public function submitExcuse(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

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

        // Redirect to the plain student page (no "edit_excuse" in the URL),
        // so the inline edit form closes instead of reopening itself.
        return redirect('/attendance/student?placement_id=' . $attendance->placement_id)
            ->with('excuse_submitted', true);
    }

    // Web page: a student's own attendance.
    // TEMPORARY: takes placement_id from the URL query string for now —
    // once auth exists, this should come from the logged-in student's token instead.
    public function studentView(Request $request)
    {
        app()->setLocale(session('locale', 'en'));

        $placementId = $request->query('placement_id', 1);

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
            'placementId' => $placementId,
            'editExcuseId' => $request->query('edit_excuse'),
        ]);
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
