<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AttendanceSeeder extends Seeder
{
    
    public function run(): void
    {
        $path = database_path('data/attendance_data.json');
        $rows = json_decode(File::get($path), true);

        foreach ($rows as $row) {
            DB::table('attendances')->updateOrInsert(
                ['placement_id' => $row['placement_id'], 'date' => $row['date']],
                [
                    'check_in' => $row['check_in'],
                    'check_out' => $row['check_out'],
                    'hours' => $row['hours'],
                    'status' => $row['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command?->info('Seeded ' . count($rows) . ' attendance records.');
    }
}
