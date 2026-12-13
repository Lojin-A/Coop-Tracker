<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class WeeklyReportSeeder extends Seeder
{
    public function run(): void
    {
        // Same as Jana's coop_data.json: active placements 1..24 start on Sunday 2026-11-01
        $start = Carbon::parse('2026-11-01');

        // Default: weeks 1-4 reviewed, week 5 submitted (waiting for supervisor), week 6 submitted.
        // Special cases to test /api/reports/late  ('none' = no report at all)
        $special = [
            1  => [6 => 'none'],                             // jana: week 6 left empty -> submit it live in the demo
            2  => [3 => 'none', 5 => 'none'],                // two missing weeks -> 2 late rows
            5  => [4 => 'changes_requested'],                // NOT late (supervisor already reviewed it)
            9  => [5 => 'none'],                             // ahmed's student: week 5 missing -> late
            10 => [6 => 'draft'],                            // draft in the current week -> not late yet
            17 => [4 => 'changes_requested', 5 => 'draft'],  // ahmed's student: week 5 draft -> late
            31 => [5 => 'none'],                             // raneem: week 5 missing -> late
            33 => [6 => 'none'],                             // jana alsahafi: week 6 empty -> submit live
        ];

        $topics = [
            1 => 'Orientation, safety induction and meeting the team.',
            2 => 'Set up the development environment and read the system documentation.',
            3 => 'Fixed small bugs in the internal web portal with my mentor.',
            4 => 'Built a new form page and connected it to the database.',
            5 => 'Wrote test cases and joined the weekly team meeting.',
            6 => 'Prepared a short demo of my work for the department.',
        ];

        $placements = array_merge(range(1, 24), [31, 32, 33]);   // 24 old + 3 new (Raneem, Lojin, Jana S.)
        foreach ($placements as $p) {
           
            for ($w = 1; $w <= 6; $w++) {

                $status = $special[$p][$w] ?? ($w <= 4 ? 'reviewed' : 'submitted');

                if ($status === 'none') {
                    continue; // no report for this week
                }

                // Sent on Thursday of that week (Sunday + 4 days)
                $sentAt = $start->copy()->addDays(($w - 1) * 7 + 4);

                $feedback = null;
                if ($status === 'reviewed') {
                    $feedback = 'Good work, keep going.';
                } elseif ($status === 'changes_requested') {
                    $feedback = 'Please add more details about your tasks.';
                }

                DB::table('weekly_reports')->insert([
                    'placement_id' => $p,
                    'week_no'      => $w,
                    'content'      => 'Week '.$w.': '.$topics[$w],
                    'status'       => $status,
                    'feedback'     => $feedback,
                    'created_at'   => $sentAt,
                    'updated_at'   => $feedback ? $sentAt->copy()->addDays(3) : $sentAt, // reviewed on Sunday
                ]);
            }
        }
    }
}
