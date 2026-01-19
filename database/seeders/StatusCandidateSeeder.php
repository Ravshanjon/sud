<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusCandidateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            ['id' => 1, 'name' => 'Muhokama qilingan'],
            ['id' => 2, 'name' => 'Qaytarilgan'],
            ['id' => 3, 'name' => 'O‘rganishda'],
        ];
        foreach ($statuses as $status) {
            DB::table('status_candidates')->updateOrInsert(
                ['id' => $status['id']],
                ['name' => trim($status['name'])]
            );
        }
    }
}
