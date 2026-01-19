<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrisionTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['name' => 'Hayfsan', 'score' => 15],
            ['name' => 'Ogoxlantirish', 'score' => 15],
            ['name' => 'Jarima', 'score' => 15],
            ['name' => 'Jazo qo\'llanilmasdan tugatilgan', 'score' => 0],
            ['name' => 'Vakolatlarini muddatidan ilgari tugatish', 'score' => 0],
            ['name' => 'Malaka darajasini bir pog\'onaga pasaytirish', 'score' => 0],
            ['name' => 'Muhokama bilan chegaralanib, ish yuritishdan tugatilgan', 'score' => 0],
        ];
        foreach ($items as $item) {
            DB::table('prision_type')->insert($item);
        }
    }
}
