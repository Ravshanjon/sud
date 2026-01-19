<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            ['id' => 1, 'name' => 'Ozod'],
            ['id' => 2, 'name' => 'Yangi muddat'],
            ['id' => 3, 'name' => 'Ilk bor'],
            ['id' => 4, 'name' => 'Navbatdagi muddat'],
            ['id' => 5, 'name' => 'Uzaytirish'],
        ];

        foreach ($types as $type) {
            DB::table('types')->updateOrInsert(
                ['id' => $type['id']],
                ['name' => trim($type['name'])]
            );
        }
    }
}
