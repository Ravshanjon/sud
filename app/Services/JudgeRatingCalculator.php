<?php

namespace App\Services;

use App\Models\JudgeRatingHistory;
use App\Models\Judges;
use App\Models\Judges_Stages;
use Illuminate\Support\Facades\Log;

class JudgeRatingCalculator
{
    public static function calculate(): void
    {
        Log::info('🔁 JudgeRatingCalculator START');

        self::calculateSupremeCourt();
        self::calculateRegions();

        Log::info('🏁 JudgeRatingCalculator END');
    }

    /* ============================================================
     |  OLIY SUD
     |============================================================ */
    private static function calculateSupremeCourt(): void
    {
        Log::info('========== OLIY SUD HISOB START ==========');

        $judges = Judges::whereHas('judges_stages', function ($q) {
            $q->where('position_category_id', 4)
                ->where(fn ($qq) =>
                $qq->whereNull('end_date')->orWhere('end_date', '>', now())
                );
        })->get();

        if ($judges->isEmpty()) return;

        // ⚠️ FAQAT ETHICS O‘RTACHASI
        $avgEthics = round($judges->avg('ethics_score'), 1);

        /**
         * OLIY SUD RAISI
         */
        self::applyEthicsAndSave(
            Judges_Stages::whereNull('region_id')
                ->where('position_category_id', 1)
                ->active()
                ->first(),
            $avgEthics,
            'supreme_chief'
        );

        /**
         * OLIY SUD ZAMLARI
         */
        $judges->groupBy(fn ($j) => $j->latestStage()?->court_specialty_id)
            ->filter()
            ->each(function ($specJudges, $specialtyId) {

                $avg = round($specJudges->avg('ethics_score'), 1);

                $stage = Judges_Stages::whereNull('region_id')
                    ->whereIn('position_category_id', [2, 3])
                    ->where('court_specialty_id', $specialtyId)
                    ->active()
                    ->first();

                self::applyEthicsAndSave($stage, $avg, 'supreme_deputy');
            });

        Log::info('========== OLIY SUD HISOB END ==========');
    }

    /* ============================================================
     |  VILOYATLAR
     |============================================================ */
    private static function calculateRegions(): void
    {
        Log::info('========== VILOYAT HISOB START ==========');

        $regions = Judges_Stages::active()
            ->whereNotNull('region_id')
            ->get()
            ->groupBy('region_id');

        foreach ($regions as $regionId => $stages) {

            $judgeIds = $stages->where('position_category_id', 4)
                ->pluck('judge_id')
                ->filter();

            if ($judgeIds->isEmpty()) continue;

            $judges = Judges::whereIn('id', $judgeIds)->get();
            $avgEthics = round($judges->avg('ethics_score'), 1);

            // Viloyat raisi
            self::applyEthicsAndSave(
                $stages->firstWhere('position_category_id', 1),
                $avgEthics,
                'region_chief'
            );

            // Viloyat zam
            $stages->where('position_category_id', 4)
                ->groupBy('court_specialty_id')
                ->filter()
                ->each(function ($specStages, $specialtyId) use ($stages) {

                    $judgeIds = $specStages->pluck('judge_id')->filter();
                    if ($judgeIds->isEmpty()) return;

                    $avg = round(
                        Judges::whereIn('id', $judgeIds)->avg('ethics_score'),
                        1
                    );

                    $stage = $stages
                        ->where('position_category_id', 3)
                        ->where('court_specialty_id', $specialtyId)
                        ->first();

                    self::applyEthicsAndSave($stage, $avg, 'region_deputy');
                });
        }

        Log::info('========== VILOYAT HISOB END ==========');
    }

    /* ============================================================
     |  YAGONA SAQLASH LOGIKASI (0 dan)
     |============================================================ */
    private static function applyEthicsAndSave(
        ?Judges_Stages $stage,
        float $ethics,
        string $source
    ): void {
        if (! $stage?->judge_id) return;

        // penalty to‘g‘ri hisoblanishi uchun relation yuklaymiz
        $judge = Judges::with('serviceinspection')->find($stage->judge_id);
        if (! $judge) return;

        // 1️⃣ Ethics score ni yangilaymiz
        $judge->ethics_score = $ethics;
        $judge->save(); // ⚠️ avval saqlash shart

        // 2️⃣ YAKUNIY RATING — ACCESSOR ORQALI
        $totalRating = $judge->overall_score; // 🔥 TO‘G‘RI JOY

        // 3️⃣ Judges jadvaliga yozamiz
        $judge->rating = $totalRating;
        $judge->save();

        // 4️⃣ History’ga YAKUNIY rating yozamiz
        self::writeHistory(
            (string) $judge->id,
            $totalRating,
            $source
        );

        Log::info('📊 Rating updated', [
            'judge_id' => $judge->id,
            'ethics'   => $ethics,
            'rating'   => $totalRating,

        ]);
    }

    private static function writeHistory(string $judgeId, float $rating, string $source): void
    {
        JudgeRatingHistory::updateOrCreate(
            [
                'judge_id' => $judgeId,

                'created_at' => now()->startOfDay(),
            ],
            [
                'rating' => $rating,
            ]
        );
    }
}
