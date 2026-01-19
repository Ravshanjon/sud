<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ParentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $relations = [
            'Otasi',
            'Onasi',
            'Opasi',
            'Singlisi',
            'Akasi',
            'Ukasi',
            'Turmush o‘rtog‘i',
            'Qizi',
            'O‘g‘li',
            'Qaynotasi',
            'Qaynonasi',
            'Qaynakasi',
            'Qaynopasi',
            'Qaynukasi',
            'Qaynsingilisi',
        ];

        foreach ($relations as $name) {
            DB::table('parents')->updateOrInsert(
                ['name' => $name],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
