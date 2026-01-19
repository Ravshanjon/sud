<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PositionCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $position_categories = [
            'Sud raisi',
            'Rais birinchi o\'rinbosari',
            'Rais o\'rinbosari',
            'Sudya',
        ];

        foreach ($position_categories as $position_category) {
            DB::table('position_categories')->insert([  // Use the correct table name here
                'name' => $position_category,
            ]);
        }
    }
}
