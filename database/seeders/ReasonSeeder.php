<?php

namespace Database\Seeders;

use App\Models\Instance;
use App\Models\Reason;
use App\Models\TypeOfDecision;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reasons = [
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Moddiy zarar miqdori oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Moddiy zarar miqdori oʼzgartirilgan','score'=>1],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Аshyoviy dalil taqdiri qismi bekor qilingan yoki oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Аshyoviy dalil taqdiri qismi bekor qilingan yoki oʼzgartirilgan','score'=>1],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Zararni qoplash manbai yoki undirish usuli oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Zararni qoplash manbai yoki undirish usuli oʼzgartirilgan','score'=>1],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Oʼta xavfli retsidivist deb topish qismi chiqarilgan','score'=>2],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Oʼta xavfli retsidivist deb topilgan','score'=>2],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Oʼta xavfli retsidivist deb topilgan','score'=>4],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Koloniya turi oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Koloniya turi oʼzgartirilgan','score'=>4],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Jinoyat kodeksi talablariga rioya etilmaganligi sababli jazo turi va miqdori oʼzgartirilgan','score'=>6],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Jinoyat kodeksi talablariga rioya etilmaganligi sababli jazo turi va miqdori oʼzgartirilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>4,'name'=>'Jinoyat malakasi oʼzgartirilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Jinoyat malakasi oʼzgartirilgan','score'=>6],
            ['type_of_decision_id'=>1,'instances_id'=>1,'name'=>'Jinoyat kodeksi talablariga rioya etilmaganligi sababli ish yangidan koʼrish uchun yuborilgan','score'=>6],
            ['type_of_decision_id'=>1,'instances_id'=>2,'name'=>'Jinoyat kodeksi talablariga rioya etilmaganligi sababli ish yangidan koʼrish uchun yuborilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>1,'name'=>'Jinoyat protsessual kodeksi talablariga rioya etilmaganligi sababli ish yangidan koʼrish uchun yuborilgan','score'=>6],
            ['type_of_decision_id'=>1,'instances_id'=>2,'name'=>'Jinoyat protsessual kodeksi talablariga rioya etilmaganligi sababli ish yangidan koʼrish uchun yuborilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>1,'name'=>'Xalqaro shartnomalar rioya etilmaganligi sababli ish yangidan koʼrish uchun yuborilgan','score'=>6],
            ['type_of_decision_id'=>1,'instances_id'=>2,'name'=>'Xalqaro shartnomalar rioya etilmaganligi sababli ish yangidan koʼrish uchun yuborilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>1,'name'=>'Oqlov hukmi chiqarilgan','score'=>8],
            ['type_of_decision_id'=>1,'instances_id'=>2,'name'=>'Oqlov hukmi chiqarilgan','score'=>4],
            ['type_of_decision_id'=>1,'instances_id'=>1,'name'=>'Ish JPK 83-m.ga asosan tugatilgan','score'=>8],
            ['type_of_decision_id'=>1,'instances_id'=>2,'name'=>'Ish JPK 83-m.ga asosan tugatilgan','score'=>4],
            ['type_of_decision_id'=>2,'instances_id'=>1,'name'=>'Аyblov hukmi chiqarilgan','score'=>8],
            ['type_of_decision_id'=>2,'instances_id'=>2,'name'=>'Аyblov hukmi chiqarilgan','score'=>4],
            ['type_of_decision_id'=>2,'instances_id'=>3,'name'=>'Аshyoviy dalil taqdiri qismi bekor qilingan yoki oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>2,'instances_id'=>4,'name'=>'Аshyoviy dalil taqdiri qismi bekor qilingan yoki oʼzgartirilgan','score'=>1],
            ['type_of_decision_id'=>2,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>6],
            ['type_of_decision_id'=>2,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>3],
            ['type_of_decision_id'=>3,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>3,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>1],
            ['type_of_decision_id'=>3,'instances_id'=>3,'name'=>'Ishni tugatish asosi oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>3,'instances_id'=>4,'name'=>'Ishni tugatish asosi oʼzgartirilgan','score'=>1],
            ['type_of_decision_id'=>4,'instances_id'=>1,'name'=>'Ish MJtK 271-m. 1-bandiga asosan tugatilgan','score'=>4],
            ['type_of_decision_id'=>4,'instances_id'=>2,'name'=>'Ish MJtK 271-m. 1-bandiga asosan tugatilgan','score'=>2],
            ['type_of_decision_id'=>4,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>4,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>1],
            ['type_of_decision_id'=>4,'instances_id'=>1,'name'=>'Ish qoʼshimcha surishtiruvga yuborilgan','score'=>2],
            ['type_of_decision_id'=>4,'instances_id'=>2,'name'=>'Ish qoʼshimcha surishtiruvga yuborilgan','score'=>1],
            ['type_of_decision_id'=>4,'instances_id'=>3,'name'=>'Huquqbuzarlik malakasi oʼzgartirilgan','score'=>2],
            ['type_of_decision_id'=>4,'instances_id'=>4,'name'=>'Huquqbuzarlik malakasi oʼzgartirilgan','score'=>1],
            ['type_of_decision_id'=>5,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>5,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>1],
            ['type_of_decision_id'=>6,'instances_id'=>1,'name'=>'Yangi hal qiluv qarori chiqarilgan','score'=>6],
            ['type_of_decision_id'=>6,'instances_id'=>2,'name'=>'Yangi hal qiluv qarori chiqarilgan','score'=>3],
            ['type_of_decision_id'=>6,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>4],
            ['type_of_decision_id'=>6,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>6,'instances_id'=>3,'name'=>'-','score'=>2],
            ['type_of_decision_id'=>6,'instances_id'=>4,'name'=>'-','score'=>1],
            ['type_of_decision_id'=>7,'instances_id'=>1,'name'=>'Hal qiluv qarori chiqarilgan','score'=>2],
            ['type_of_decision_id'=>7,'instances_id'=>2,'name'=>'Hal qiluv qarori chiqarilgan','score'=>1],
            ['type_of_decision_id'=>7,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>9,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>4],
            ['type_of_decision_id'=>9,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>9,'instances_id'=>3,'name'=>'-','score'=>2],
            ['type_of_decision_id'=>9,'instances_id'=>4,'name'=>'-','score'=>1],
            ['type_of_decision_id'=>10,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>10,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>1],
            ['type_of_decision_id'=>12,'instances_id'=>1,'name'=>'Yangi hal qiluv qarori chiqarilgan','score'=>6],
            ['type_of_decision_id'=>12,'instances_id'=>2,'name'=>'Yangi hal qiluv qarori chiqarilgan','score'=>3],
            ['type_of_decision_id'=>12,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>4],
            ['type_of_decision_id'=>12,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>12,'instances_id'=>3,'name'=>'-','score'=>2],
            ['type_of_decision_id'=>12,'instances_id'=>4,'name'=>'-','score'=>1],
            ['type_of_decision_id'=>13,'instances_id'=>1,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>2],
            ['type_of_decision_id'=>13,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>1],
            ['type_of_decision_id'=>3,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>1],
            ['type_of_decision_id'=>2,'instances_id'=>2,'name'=>'Ish yangidan koʼrish uchun yuborilgan','score'=>3],
            ['type_of_decision_id'=>9,'instances_id'=>2,'name'=>'Yangi hal qiluv qarori chiqarilgan','score'=>3],
            ['type_of_decision_id'=>9,'instances_id'=>2,'name'=>'Yangi ayblov hukmi chiqarilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>2,'name'=>'Yangi ayblov hukmi chiqarilgan','score'=>3],
            ['type_of_decision_id'=>1,'instances_id'=>1,'name'=>'Yangi ayblov hukmi chiqarilgan','score'=>6],
            ['type_of_decision_id'=>1,'instances_id'=>3,'name'=>'Oʼta xavfli retsidivist deb topish qismi chiqarilgan','score'=>4],
        ];

        foreach ($reasons as $reason) {
            // Check if foreign keys exist to avoid constraint errors
            $typeExists = TypeOfDecision::find($reason['type_of_decision_id']);
            $instanceExists = Instance::find($reason['instances_id']);

            if ($typeExists && $instanceExists) {
                Reason::create($reason);
            } else {
                echo "❌ Otib ketdi: type_of_decision_id {$reason['type_of_decision_id']} yoki instances_id {$reason['instances_id']} topilmadi!\n";
            }
        }
    }
}
