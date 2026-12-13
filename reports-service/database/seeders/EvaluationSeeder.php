<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EvaluationSeeder extends Seeder
{
    public function run(): void
    {
        // Fixed scores so the results are the same on every machine
        // (placements 5, 6 and the new 31-33 have no evaluation yet)
        $fixed = [
            1 => [5, 4, 4, 5, 4],   // 22
            2 => [4, 4, 5, 4, 4],   // 21
            3 => [3, 4, 3, 4, 3],   // 17
            4 => [5, 5, 4, 5, 4],   // 23
        ];

        foreach ($fixed as $p => $s) {
            $scores = [
                'technical_skills' => $s[0],
                'teamwork'         => $s[1],
                'communication'    => $s[2],
                'punctuality'      => $s[3],
                'initiative'       => $s[4],
            ];

            DB::table('evaluations')->insert(array_merge($scores, [
                'placement_id' => $p,
                'total'        => array_sum($scores),
                'comments'     => 'Test evaluation for placement '.$p,
                'status'       => 'submitted',
                'created_at'   => Carbon::now(),
                'updated_at'   => Carbon::now(),
            ]));
        }
    }
}
