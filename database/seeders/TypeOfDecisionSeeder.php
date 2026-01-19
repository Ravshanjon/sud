<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TypeOfDecisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['name' => 'Ayblov hukmi', 'job_category_id' => 1],
            ['name' => 'Oqlov hukmi', 'job_category_id' => 1],
            ['name' => 'Ishni tugatish ajrimi', 'job_category_id' => 1],
            ['name' => 'Jazo qo‘llash to‘g‘risida qaror', 'job_category_id' => 2],
            ['name' => 'Ishni tugatish to‘g‘risida qaror', 'job_category_id' => 2],
            ['name' => 'Hal qiluv qarori', 'job_category_id' => 3],
            ['name' => 'Ishni tugatish ajrimi', 'job_category_id' => 3],
            ['name' => 'Ko‘rmasdan qoldirish ajrimi', 'job_category_id' => 3],
            ['name' => 'Hal qiluv qarori', 'job_category_id' => 4],
            ['name' => 'Ishni tugatish ajrimi', 'job_category_id' => 4],
            ['name' => 'Ko‘rmasdan qoldirish ajrimi', 'job_category_id' => 4],
            ['name' => 'Hal qiluv qarori', 'job_category_id' => 5],
            ['name' => 'Ishni tugatish ajrimi', 'job_category_id' => 5],
            ['name' => 'Ko‘rmasdan qoldirish ajrimi', 'job_category_id' => 5],
        ];

        foreach ($data as $item) {
            \App\Models\TypeOfDecision::create($item);
        }
    }
}
