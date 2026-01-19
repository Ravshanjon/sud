<?php

namespace Database\Seeders;

use App\Models\SupermeJudges;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupremeJudgesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $judges = [
            'X.Kamolov',
            'I.Xakimov',
            'V.Fayzullayev',
            'B.Sabirov',
            'O.Mirzamaxmudov',
            'M.Kalandarova',
            'M.Kukiyev',
        ];

        foreach ($judges as $name) {
            SupermeJudges::create([
                'name' => $name,
            ]);
        }
    }
}
