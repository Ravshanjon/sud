<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class RegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $regions = [
            'Andijon viloyati',
            'Buxoro viloyati',
            'Farg\'ona viloyati',
            'Jizzax viloyati',
            'Xorazm viloyati',
            'Namangan viloyati',
            'Navoiy viloyati',
            'Qashqadaryo viloyati',
            'Qoraqalpog\'iston Respublikasi',
            'Samarqand viloyati',
            'Sirdaryo viloyati',
            'Surxondaryo viloyati',
            'Toshkent shahar',
            'Toshkent viloyati',
        ];

        foreach ($regions as $region) {
            DB::table('regions')->insert([
                'name' => $region,
            ]);
        }
    }
}
