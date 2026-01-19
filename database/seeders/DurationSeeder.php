<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $duration = [
            '5 yil',
            '10 yil',
            'Vakolat muddatining qolgan davriga',
            'Vakolat muddatining 5 yiliga',
            'Olidngi vakolat muddatiga',
            'Muddatsiz',
        ];

        foreach ($duration as $durations) {
            DB::table('durations')->insert([
                'name' => $durations,
            ]);
        }
    }
}
