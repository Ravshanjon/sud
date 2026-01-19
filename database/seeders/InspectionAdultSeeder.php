<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InspectionAdultSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Ariza (shikoyat)',
            'Ariza (shikoyat) va faoliyatni o‘rganish',
            'Taqdimnoma',
            'Faoliyatini o‘rganish',
            'Faoliyatini o‘rganish va Ariza (Shikoyat)',
            'Xususiy ajrim',
        ];
        foreach ($names as $name) {
            DB::table('inspection_adults')->insert([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

}
