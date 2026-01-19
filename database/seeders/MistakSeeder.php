<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MistakSeeder extends Seeder
{
    public function run(): void
    {
        $mistakes = [
            ['name' => 'Sud majlisi bayonnomasi yuritilmagan yoki imzolanmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Sud muhokamasi muddatiga rioya etilmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Yakuniy sud qarorini o\'z vaqtida yozilmagan yoki imzolanmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Yakuniy sud qarori o\'z vaqtida taraflarga yuborilmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Yakuniy sud qarori o\'z vaqtida ijroga qaratilmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Ishni yuritishda protsessual qonun normalariga rioya qilinmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Mehnat qonunchiligiga rioya qilinmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Ijro intizomiga rioya qilinmagan', 'type' => 'Masʼuliyat'],
            ['name' => 'Sudyaning odobi umumiy qoidalariga rioya etilmagan', 'type' => 'Odob'],
            ['name' => 'Kasbiy faoliyatni amalga oshirishda odob prinsiplari va qoidalariga rioya etilmagan', 'type' => 'Odob'],
            ['name' => 'Xizmatdan tashqari vaqtdagi odob qoidalariga rioya etilmagan', 'type' => 'Odob'],
            ['name' => 'Maʼmuriy huquqbuzarlik sodir etilgan', 'type' => 'Odob'],
        ];

        foreach ($mistakes as $mistake) {
            DB::table('mistakes')->updateOrInsert(
                ['name' => $mistake['name']],
                [
                    'type' => $mistake['type'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

}
