<?php

namespace App\Filament\Imports;

use App\Models\CourtName;
use App\Models\Establishment;
use App\Models\Positions;
use App\Models\Regions;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EstablishedImporter implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public $chunk, public $file)
    {
    }

    public function handle(): void
    {
        $courtTypeMapping = [
            'Oliy sud' => 1,
            'Umumyurisdiksiya sudi' => 2,
            'Ma\'muriy sud' => 3,
            'Harbiy sud' => 4,
        ];

        $regionMapping = [
            'Farg\'ona viloyati' => 3,
            'Toshkent viloyati' => 14,
            'Toshkent shahri' => 13,
            'Samarqand viloyati' => 10,
            'Qashqadaryo viloyati' => 8,
            'Surhondaryo viloyati' => 12,
            'Jizzah viloyati' => 4,
            'Andijon viloyati' => 1,
            'Buhoro viloyati' => 2,
            'Qoraqalpog\'iston Respublikasi' => 9,
            'Navoiy viloyati' => 7,
            'Sirdaryo viloyati' => 11,
            'Namangan viloyati' => 6,
            'Xorazm viloyati' => 5,
        ];

        $positionCategoryMap = [
            'Sud raisi' => 1,
            'Rais birinchi o\'rinbosari' => 2,
            'Rais o\'rinbosari' => 3,
            'Sudya' => 4,
        ];

        foreach ($this->chunk as $row) {
            try {
                $numberState = intval($row['number_state'] ?? 0);
                if (!$numberState) continue;

                // 1. Region aniqlash
                $regionName = trim($row['region_name'] ?? $row['c'] ?? '');
                $regionId = $regionMapping[$regionName]
                    ?? Regions::where('name', $regionName)->value('id');

                if (!$regionId && $regionName) {
                    Log::warning("❗ Region topilmadi: [$regionName]", $row);
                }

                // 2. Sud turi
                $courtType = trim($row['court_type'] ?? '');
                $courtTypeId = \App\Models\CourtType::where('name', $courtType)->value('id');

                // 3. Sud nomi
                $courtName = trim($row['court_name_id'] ?? '');
                $courtNameId = CourtName::where('name', $courtName)->value('id');
                if (!$courtNameId && $courtName) {
                    Log::warning("❗ Sud nomi topilmadi: [$courtName]", $row);
                }

                // 4. Lavozim (positions)
                $positionName = trim($row['positions'] ?? '');
                $positionId = Positions::where('name', $positionName)->value('id');
                if (!$positionId && $positionName) {
                    Log::warning("❗ Lavozim topilmadi: [$positionName]", $row);
                }

                // 5. Lavozim тоифаси (kategoriya)
                $positionCategoryName = trim($row['position_id'] ?? '');
                $positionCategoryId = $positionCategoryMap[$positionCategoryName] ?? null;
                if (!$positionCategoryId && $positionCategoryName) {
                    Log::warning("❗ Lavozim тоифаси нотўғри: [$positionCategoryName]", $row);
                }

                // 6. Хужжат тури
                $documentTypeName = trim($row['Xujjat turi'] ?? '');
                $documentTypeId = \App\Models\DocumentType::where('name', $documentTypeName)->value('id');

                if (!$documentTypeId && $documentTypeName) {
                    Log::warning("❗ Хужжат тури топилмади: [$documentTypeName]", $row);
                }
                $courtSpecialtyName = trim($row['court_specialty'] ?? ''); // Excel faylingizdagi ustun nomi bo‘yicha

                $courtSpecialtyId = null;

                if (!empty($courtSpecialtyName)) {
                    $specialty = \App\Models\CourtSpeciality::where('name', $courtSpecialtyName)->first();
                    $courtSpecialtyId = $specialty?->id;

                    if (!$courtSpecialtyId) {
                        Log::warning("❗ Суд ихтисослиги топилмади: [$courtSpecialtyName]", $row);
                    }
                }

                // 7. Ma'lumotlar saqlash
                $data = [
                    'region_id'            => $regionId,
                    'court_type_id'        => $courtTypeId,
                    'court_name_id'        => $courtNameId,
                    'position_id'          => $positionId,
                    'position_category_id' => $positionCategoryId,
                    'document_type_id'     => $documentTypeId,
                    'court_specialty_id'   => $courtSpecialtyId,
                ];

                Establishment::updateOrCreate(
                    ['number_state' => $numberState],
                    array_filter($data, fn($v) => $v !== null)
                );

                Log::info("✅ Saqlandi: number_state={$numberState}, region={$regionName} (ID={$regionId})");

            } catch (\Throwable $e) {
                Log::error("❌ Import xatoligi: " . $e->getMessage(), [
                    'row' => $row,
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }
}
