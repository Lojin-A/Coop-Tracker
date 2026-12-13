<?php

namespace App\Http\Controllers;

use App\Services\AttendanceApi;
use App\Services\StatsService;
use App\Services\ReportsApi;
use App\Services\AuthApi;

class DashboardController extends Controller
{
            public function coordinator(StatsService $stats, ReportsApi $reports, AuthApi $auth, AttendanceApi $attendance)
    {
        return view('dashboard.coordinator', [
            'stats' => $stats->coordinator($reports->late(), $auth->stats(), $auth->placements(), $attendance->hours()),
        ]);
    }

       public function supervisor(StatsService $stats, AuthApi $auth, AttendanceApi $attendance, ReportsApi $reports)
    {
        $placements = $auth->placements();
        $hoursMap   = [];

        foreach ($placements ?? [] as $placement) {
            $hoursMap[$placement['id']] = $attendance->hoursFor($placement['id']);
        }

        return view('dashboard.supervisor', [
            'stats' => $stats->supervisor($attendance->stats(), $placements, $hoursMap, $reports->all()),
        ]);
    }

        public function student(StatsService $stats, AuthApi $auth, AttendanceApi $attendance, ReportsApi $reports)
    {
        $me = $auth->me();
        $id = $me['placement_id'] ?? null;

        return view('dashboard.student', [
            'stats' => $stats->student(
                $me,
                $id ? $attendance->hoursFor($id) : null,
                $id ? $reports->reportsFor($id) : null,
                $id ? $auth->placement($id) : null
            ),
        ]);
    }
}