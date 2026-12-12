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
                    'week'    => 'Week ' . $row['week_no'],
                    'days'    => round(Carbon::parse($row['submitted_at'])->diffInDays(now())) . ' days',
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
                ['name' => 'Auth & Placements', 'live' => $isPlacementsLive],
                ['name' => 'Attendance',        'live' => $isHoursLive],
                ['name' => 'Reports',           'live' => $isLateLive],
            ],
            'kpis' => [
                ['label' => 'Active students',     'value' => $activeStudents, 'note' => $isPlacementsLive ? 'live from auth service' : 'sample data', 'class' => 'text-accent'],
                ['label' => 'Partner companies',   'value' => $companyCount,   'note' => $isPlacementsLive ? 'live from auth service' : 'sample data', 'class' => 'text-accent'],
                ['label' => 'Avg hours completed', 'value' => $avgHours,       'note' => $isHoursLive ? 'of 640 · live from attendance' : 'of 640 required', 'class' => 'text-muted-2'],
                ['label' => 'Late reports',        'value' => $lateCount,      'note' => $isLateLive ? 'live from reports service' : 'sample data', 'class' => 'text-warn'],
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
                ['label' => 'My students',       'value' => '6',      'note' => 'all active',       'class' => 'text-accent'],
                ['label' => 'Pending approvals', 'value' => $pending, 'note' => $isLive ? 'live from attendance service' : 'sample data', 'class' => 'text-warn'],
                ['label' => 'Reports to review', 'value' => '4',      'note' => '2 new',            'class' => 'text-danger-2'],
                ['label' => 'Evaluations due',   'value' => '2',      'note' => 'end of training',  'class' => 'text-muted-2'],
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

    public function student()
    {
        return [
            'name'     => 'Sara Khan',
            'company'  => 'SABIC',
            'hours'    => 312,
            'required' => 640,
            'percent'  => 49,
            'end_date' => '12 Jan 2027',
            'today'    => 'Checked in at 07:56 · not checked out yet',
            'weeks'    => $this->studentWeeks(),
            'reports'  => [
                ['week' => 'Week 6', 'status' => 'Waiting for review', 'pill' => 'pill-wait'],
                ['week' => 'Week 5', 'status' => 'Reviewed',           'pill' => 'pill-done'],
                ['week' => 'Week 4', 'status' => 'Reviewed',           'pill' => 'pill-done'],
                ['week' => 'Week 3', 'status' => 'Reviewed',           'pill' => 'pill-done'],
            ],
            'next_week' => 7,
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