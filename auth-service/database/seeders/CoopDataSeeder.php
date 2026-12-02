<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class CoopDataSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/coop_data.json');
        $data = json_decode(File::get($path), true);

        $this->seedTable('companies', $data['companies']);

        $users = array_map(function ($user) {
            $user['password'] = Hash::make('password');
            return $user;
        }, $data['users']);
        $this->seedTable('users', $users);

        $this->seedTable('placements', $data['placements']);
    }

    private function seedTable(string $table, array $rows): void
    {
        if (! Schema::hasTable($table)) {
            $this->command->warn("Table [$table] not found, skipped.");
            return;
        }

        $columns = Schema::getColumnListing($table);

        foreach ($rows as $row) {
            // roles stored as role_id (roles table) instead of a role column
            if (isset($row['role']) && ! in_array('role', $columns) && in_array('role_id', $columns)) {
                $row['role_id'] = DB::table('roles')->where('name', $row['role'])->value('id');
            }

            $row = array_intersect_key($row, array_flip($columns));

            if (in_array('created_at', $columns)) {
                $row['created_at'] = now();
                $row['updated_at'] = now();
            }

            DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
        }

        $this->command->info("Seeded " . count($rows) . " rows into [$table].");
    }
}
