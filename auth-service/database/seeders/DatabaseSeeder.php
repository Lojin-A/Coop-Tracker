<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // All seed data comes from database/data/coop_data.json (shared with the team)
        $this->call(CoopDataSeeder::class);
    }
}
