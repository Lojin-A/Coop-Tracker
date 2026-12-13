<?php

namespace App\Services;

class StatsService
{
    public function coordinator($lateLive = null, $placementsLive = null, $placementList = null, $hoursLive = null)
    {
        $isLateLive       = $lateLive !== null;
        $isPlacementsLive = $placementsLive !== null;
        $isHoursLive      = $hoursLive !== null;

        // lookup table: placement id => student and company name
        $names = [];

        foreach ($placementList ?? [] as $placement) {
                        $names[$placement['id']] = [
                'student' => $placement['student_name'],
                'company' => $placement['company_name'],
                'phone'   => $placement['phone'] ?? null,
                'chat_id' => $placement['telegram_chat_id'] ?? null,
            ];
        }

        // late reports
        if ($isLateLive) {
            $late = [];

            foreach ($lateLive as $row) {
                $info = $names[$row['placement_id']] ?? null;

                $late[] = [
                    'student' => $info['student'] ?? ('Placement #' . $row['placement_id']),
                    'company' => $info['company'] ?? '—',
                    'week'    => __('dash.week') . ' ' . $row['week_no'],
                     'days'    => trans_choice('dash.days_count', (int) $row['days_late']),
                    'phone'   => $info['phone'] ?? null,
                    'chat_id' => $info['chat_id'] ?? null,
                      ];
            }

            $lateCount = count($late);
        } else {
            $late = [
                ['student' => 'Sara Khan',   'company' => 'SABIC',   'week' => 'Week 6', 'days' => '3 days'],
                ['student' => 'Noura Ali',   'company' => 'RCJY',    'week' => 'Week 6', 'days' => '2 days'],
                ['student' => 'Maha Otaibi', 'company' => 'Marafiq', 'week' => 'Week 5', 'days' => '8 days'],
                ['student' => 'Reem Harbi',  'company' => 'Aramco',  'week' => 'Week 6', 'days' => '1 day'],
            ];

            $lateCount = 7;
        }

        // placements
        if ($isPlacementsLive) {
            $activeStudents = $placementsLive['active_placements'];
            $rows           = [];

            foreach ($placementsLive['students_per_company'] as $company) {
                $rows[] = [$company['company_name'], $company['students']];
            }

            $companyCount = count($rows);
            $max          = 1;

            foreach ($rows as $row) {
                $max = max($max, $row[1]);
            }

            $companies = $this->bars($rows, $max);
        } else {
            $activeStudents = 48;
            $companyCount   = 12;
            $companies      = $this->bars([
                ['SABIC', 9], ['RCJY', 8], ['Aramco', 7],
                ['Marafiq', 6], ['Yanbu Cement', 5], ['Others', 13],
            ], 13);
        }

        // average approved hours
        if ($isHoursLive) {
            $total = 0;

            foreach ($hoursLive as $row) {
                $total += $row['approved_hours'];
            }

            $avgHours = count($hoursLive) > 0 ? round($total / count($hoursLive)) : 0;
        } else {
            $avgHours = 312;
        }

        return [
            'services' => [
                ['name' => __('dash.svc_auth'),       'live' => $isPlacementsLive],
                ['name' => __('dash.svc_attendance'), 'live' => $isHoursLive],
                ['name' => __('dash.svc_reports'),    'live' => $isLateLive],
            ],
            'kpis' => [
                ['label' => __('dash.kpi_active_students'),   'value' => $activeStudents, 'note' => $isPlacementsLive ? __('dash.note_live_auth') : __('dash.note_sample'), 'class' => 'text-accent'],
                ['label' => __('dash.kpi_partner_companies'), 'value' => $companyCount,   'note' => $isPlacementsLive ? __('dash.note_live_auth') : __('dash.note_sample'), 'class' => 'text-accent'],
                ['label' => __('dash.kpi_avg_hours'),         'value' => $avgHours,       'note' => $isHoursLive ? __('dash.note_live_attendance') : __('dash.note_of_640'), 'class' => 'text-muted-2'],
                ['label' => __('dash.kpi_late_reports'),      'value' => $lateCount,      'note' => $isLateLive ? __('dash.note_live_reports') : __('dash.note_sample'), 'class' => 'text-warn'],
            ],
            'companies'   => $companies,
            'weeks'       => $this->weeks(),
            'line_points' => $this->linePoints(),
            'late'        => $late,
        ];
    }

    public function supervisor($live = null)
    {
        $isLive  = $live !== null;
        $pending = $live['pending_count'] ?? 9;

        return [
            'company' => 'SABIC',
            'live'    => $isLive,
            'kpis' => [
                ['label' => __('dash.kpi_my_students'),       'value' => '6',      'note' => __('dash.note_all_active'), 'class' => 'text-accent'],
                ['label' => __('dash.kpi_pending_approvals'), 'value' => $pending, 'note' => $isLive ? __('dash.note_live_att_short') : __('dash.note_sample'), 'class' => 'text-warn'],
                ['label' => __('dash.kpi_reports_to_review'), 'value' => '4',      'note' => __('dash.note_two_new'), 'class' => 'text-danger-2'],
                ['label' => __('dash.kpi_evaluations_due'),   'value' => '2',      'note' => __('dash.note_end_training'), 'class' => 'text-muted-2'],
            ],
            'pending' => [
                ['student' => 'Sara Khan',   'date' => 'Sun 4 Oct', 'in' => '07:58', 'out' => '15:02', 'hours' => '7.0'],
                ['student' => 'Noura Ali',   'date' => 'Sun 4 Oct', 'in' => '08:10', 'out' => '15:00', 'hours' => '6.8'],
                ['student' => 'Maha Otaibi', 'date' => 'Mon 5 Oct', 'in' => '07:55', 'out' => '14:30', 'hours' => '6.6'],
                ['student' => 'Reem Harbi',  'date' => 'Mon 5 Oct', 'in' => '09:20', 'out' => '15:00', 'hours' => '5.7'],
            ],
            'students' => $this->bars([
                ['Sara Khan', 410], ['Noura Ali', 372], ['Maha Otaibi', 340],
                ['Reem Harbi', 296], ['Lama Zahrani', 255], ['Hind Qahtani', 188],
            ], 640),
            'reports' => [
                ['student' => 'Noura Ali',    'week' => 'Week 7', 'date' => 'today, 09:12', 'is_new' => true],
                ['student' => 'Lama Zahrani', 'week' => 'Week 7', 'date' => 'today, 08:40', 'is_new' => true],
                ['student' => 'Sara Khan',    'week' => 'Week 7', 'date' => 'Thu 22 Oct',   'is_new' => false],
                ['student' => 'Reem Harbi',   'week' => 'Week 6', 'date' => 'Thu 15 Oct',   'is_new' => false],
            ],
        ];
    }

          public function student($me = null, $hours = null, $reportsLive = null, $placement = null)
    {
        $required = 640;
        $approved = isset($hours['approved_hours']) ? round($hours['approved_hours']) : 0;

        $reports  = [];
        $nextWeek = 1;

        foreach ($reportsLive ?? [] as $row) {
            $reviewed = $row['status'] === 'reviewed';

            $reports[] = [
                'week'   => __('dash.week') . ' ' . $row['week_no'],
                'status' => $reviewed ? __('dash.status_reviewed') : __('dash.status_waiting'),
                'pill'   => $reviewed ? 'pill-done' : 'pill-wait',
            ];

            $nextWeek = max($nextWeek, $row['week_no'] + 1);
        }

        return [
            'live'          => $hours !== null,
            'name'          => $me['name'] ?? '—',
            'company'       => $placement['company_name'] ?? '—',
            'hours'         => $approved,
            'required'      => $required,
            'percent'       => round($approved / $required * 100),
            'end_date'      => $placement['end_date'] ?? '—',
            'approved_days' => $hours['approved_days'] ?? 0,
            'absent_days'   => $hours['absent_days'] ?? 0,
            'reports'       => array_reverse($reports),
            'next_week'     => $nextWeek,
        ];
    }
    private function bars($rows, $max)
    {
        $out = [];

        foreach ($rows as $row) {
            $out[] = [
                'name'  => $row[0],
                'count' => $row[1],
                'width' => round($row[1] / $max * 100) . '%',
            ];
        }

        return $out;
    }

    private function hours()
    {
        return [32, 35, 34, 38, 36, 39, 37, 40];
    }

    private function weeks()
    {
        $out = [];

        foreach ($this->hours() as $i => $value) {
            $out[] = [
                'x'     => round(60 + $i * (460 / 7)),
                'y'     => round(190 - ($value - 28) / 14 * 150),
                'label' => 'W' . ($i + 1),
            ];
        }

        return $out;
    }

    private function studentWeeks()
    {
        $values = [34, 38, 40, 36, 41, 39, 40, 44];
        $max    = 44;
        $out    = [];

        foreach ($values as $i => $value) {
            $out[] = [
                'value'  => $value,
                'label'  => 'W' . ($i + 1),
                'height' => round($value / $max * 140) . 'px',
            ];
        }

        return $out;
    }

    private function linePoints()
    {
        $points = [];

        foreach ($this->weeks() as $week) {
            $points[] = $week['x'] . ',' . $week['y'];
        }

        return implode(' ', $points);
    }
}