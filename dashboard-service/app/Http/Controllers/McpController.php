<?php

namespace App\Http\Controllers;

use App\Services\AttendanceApi;
use App\Services\AuthApi;
use App\Services\ReportsApi;
use App\Services\TelegramApi;
use Illuminate\Http\Request;

class McpController extends Controller
{
    // GET /mcp/stats
    public function stats(AuthApi $auth, AttendanceApi $attendance, ReportsApi $reports)
    {
        $placementStats = $auth->stats();
        $hours          = $attendance->hours();
        $late           = $reports->late();

        $average = null;

        if ($hours !== null && count($hours) > 0) {
            $total = 0;

            foreach ($hours as $row) {
                $total += $row['approved_hours'];
            }

            $average = round($total / count($hours));
        }

        return response()->json([
            'active_students'        => $placementStats['active_placements'] ?? null,
            'partner_companies'      => isset($placementStats['students_per_company'])
                ? count($placementStats['students_per_company'])
                : null,
            'average_approved_hours' => $average,
            'required_hours'         => 640,
            'late_reports_count'     => $late !== null ? count($late) : null,
            'students_per_company'   => $placementStats['students_per_company'] ?? [],
            'services_online'        => [
                'auth'       => $placementStats !== null,
                'attendance' => $hours !== null,
                'reports'    => $late !== null,
            ],
        ]);
    }

    // GET /mcp/placements
    public function placements(AuthApi $auth)
    {
        $list = $auth->placements();

        if ($list === null) {
            return response()->json(['error' => 'auth service unavailable'], 503);
        }

        $out = [];

        foreach ($list as $placement) {
            $out[] = [
                'placement_id' => $placement['id'],
                'student'      => $placement['student_name'],
                'company'      => $placement['company_name'],
                'start_date'   => $placement['start_date'],
                'end_date'     => $placement['end_date'],
                'status'       => $placement['status'],
            ];
        }

        return response()->json(['count' => count($out), 'placements' => $out]);
    }

    // GET /mcp/late-reports
    public function lateReports(AuthApi $auth, ReportsApi $reports)
    {
        $late = $reports->late();

        if ($late === null) {
            return response()->json(['error' => 'reports service unavailable'], 503);
        }

        // lookup table: placement id => placement row
        $names = [];

        foreach ($auth->placements() ?? [] as $placement) {
            $names[$placement['id']] = $placement;
        }

        $out = [];

        foreach ($late as $row) {
            $placement = $names[$row['placement_id']] ?? null;

            $out[] = [
                'placement_id' => $row['placement_id'],
                'student'      => $placement['student_name'] ?? ('Placement #' . $row['placement_id']),
                'company'      => $placement['company_name'] ?? null,
                'week'         => $row['week_no'],
                'days_late'    => $row['days_late'],
                // the AI never sees the phone number or chat id, only whether we can reach them
                'can_remind'   => ! empty($placement['telegram_chat_id']),
            ];
        }

        return response()->json(['count' => count($out), 'late_reports' => $out]);
    }

    // POST /mcp/remind
    public function remind(Request $request, AuthApi $auth, ReportsApi $reports, TelegramApi $telegram)
    {
        $data = $request->validate([
            'placement_id' => 'required|integer',
        ]);

        $placement = $auth->placement($data['placement_id']);

        if (! $placement) {
            return response()->json(['error' => 'placement not found'], 404);
        }

        $chatId = $placement['telegram_chat_id'] ?? null;

        if (! $chatId) {
            return response()->json(['error' => 'this student has no Telegram contact'], 422);
        }

        $week = null;
        $days = null;

        foreach ($reports->late() ?? [] as $row) {
            if ($row['placement_id'] == $data['placement_id']) {
                $week = $row['week_no'];
                $days = $row['days_late'];
                break;
            }
        }

        $message = "Coop Tracker - late report reminder\n\n"
            . "Student: " . $placement['student_name'] . "\n"
            . ($week ? "Report: Week " . $week . "\n" : '')
            . ($days ? "Overdue by: " . $days . " day(s)\n" : '')
            . "\nPlease submit your weekly report.";

        if ($telegram->send($message, $chatId)) {
            return response()->json([
                'sent'    => true,
                'student' => $placement['student_name'],
                'channel' => 'telegram',
            ]);
        }

        return response()->json(['sent' => false, 'error' => 'telegram send failed'], 502);
    }
}
