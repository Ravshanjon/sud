<?php

namespace App\Filament\Imports;

use App\Models\Judges;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class JudgesImporter implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public $chunk, public $file)
    {
    }

    public function handle(): void
    {
        foreach ($this->chunk as $row) {
            try {
                $gender = match (trim($row['gender'] ?? '')) {
                    'Erkak' => 1,
                    'Ayol' => 0,
                    default => null,
                };

                $nationalityMapping = [
                    'O‘zbek' => 1,
                    'Qoraqalpoq' => 2,
                    'Tatar' => 3,
                    'Tojik' => 4,
                    'Qozoq' => 5,
                    'Turkman' => 6,
                    'Boshqa' => 7,
                    'Qirg‘iz' => 8,
                    'Rus' => 9,
                ];
                $nationalityId = $nationalityMapping[$row['nationality_id'] ?? ''] ?? null;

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

                $birthplace = trim($row['birth_place'] ?? '');
                $regionId = $regionMapping[$birthplace] ?? null;
                $code = trim((string)($row['codes'] ?? ''));

// 👇 endi bo‘sh bo‘lsa skip emas, yozamiz (nullable)
                if ($code === '') {
                    Log::channel('excel')->notice('Codes bo‘sh — yozib ketildi', [
                        'file' => $this->file,
                        'row_index' => $idx,
                        'pinfl' => $row['pinfl'] ?? null,
                    ]);
                }


                Judges::create([
                    'id' => (string)Str::uuid(),
                    'pinfl' => $row['pinfl'] ?? null,
                    'birth_date' => isset($row['birth_date']) ? Carbon::parse($row['birth_date'])->format('Y-m-d') : null,
                    'last_name' => $row['last_name'] ?? null,
                    'middle_name' => $row['middle_name'] ?? null,
                    'first_name' => $row['first_name'] ?? null,
                    'codes' => $code ?: null,
                    'nationality_id' => $nationalityId,
                    'university_id' => $row['university_id'] ?? null,
                    'passport_name' => $row['passport_name'] ?? null,
                    'birth_place' => $birthplace,
                    'region_id' => $regionId,
                    'gender' => $gender,
                    'special_education' => $row['special_education'] ?? null,
                ]);

            } catch (\Throwable $e) {
                Log::error('Sudya import xatoligi: ' . $e->getMessage(), [
                    'row' => $row,
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }
}

