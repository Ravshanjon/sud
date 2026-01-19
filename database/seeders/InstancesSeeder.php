<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InstancesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $instances = [
            ['id' => 1, 'name' => 'To\'liq bekor qilingan'],
            ['id' => 2, 'name' => 'Qisman bekor qilingan'],
            ['id' => 3, 'name' => 'To\'liq o\'zgartirilgan'],
            ['id' => 4, 'name' => 'Qisman o\'zgartirilgan'],
            ['id' => 5, 'name' => 'O\'zgartirilmagan'],
        ];

        foreach ($instances as $instance) {
            DB::table('instances')->updateOrInsert(
                ['id' => $instance['id']],
                [
                    'name' => $instance['name'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

    }
}
