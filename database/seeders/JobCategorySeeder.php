<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Jinoyat ishi',
            'Ma\'muriy huquqbuzalik',
            'Fuqarolik ishi',
            'Iqtisodiy ish',
            'Ma\'muriy ish',
        ];

        foreach ($categories as $name) {
            DB::table('job_categories')->updateOrInsert(
                ['name' => $name],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
