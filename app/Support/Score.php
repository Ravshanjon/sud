<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Score
{
    // ⚠️ Agar ustun nomi boshqa bo‘lsa, shu yerda almashtiring.
    private const COL = 'quality_score';

    /**
     * Atomar formulaning o'zi: +$refund − $apply
     * Masalan: AC → T1 → T2 → Rayosat hammasi “100% qaytar, 100% qo'y” tamoyili bilan.
     */
    public static function refundThenApply(string $judgeId, int $refund, int $apply, string $trace = '', string $tag = 'SC'): void
    {
        // Kiritmalarni sanitizatsiya
        $refund = max(0, (int) $refund);
        $apply  = max(0, (int) $apply);

        // Before
        $before = (int) DB::table('judges')->where('id', $judgeId)->value(self::COL);

        // Atomar UPDATE
        $rows = DB::update(
            'UPDATE judges SET ' . self::COL . ' = ' . self::COL . ' + ? - ? WHERE id = ?',
            [$refund, $apply, $judgeId]
        );

        // After
        $after = (int) DB::table('judges')->where('id', $judgeId)->value(self::COL);

        Log::info('SCORE:refundThenApply', [
            'trace'   => $trace,
            'tag'     => $tag,
            'judgeId' => $judgeId,
            'refund'  => $refund,
            'apply'   => $apply,
            'before'  => $before,
            'after'   => $after,
            'rows'    => $rows,
        ]);
    }

    /**
     * Eski semantika: “eski jarimani to‘liq qaytar, yangisini to‘liq qo‘y”.
     * swapPenalty($old, $new) ≡ refundThenApply($refund=$old, $apply=$new).
     */
    public static function swapPenalty(string $judgeId, int $old, int $new, string $trace = '', string $tag = 'GEN'): void
    {
        self::refundThenApply($judgeId, $old, $new, $trace, $tag . ':swap');
    }

    /**
     * Legacy nomi bo'lgan chaqiriqlar uchun shim (xuddi swapPenalty).
     */
    public static function replaceOnJudgeQualityRemaining(string $judgeId, int $old, int $new, string $trace = '', string $tag = 'LEGACY'): void
    {
        self::refundThenApply($judgeId, $old, $new, $trace, $tag . ':replace');
    }
    public static function fullReplace(string $judgeId, int $refund, int $apply, string $trace = '', string $tag = 'GEN'): void
    {
        DB::transaction(function () use ($judgeId, $refund, $apply, $trace, $tag) {
            $before = (int) DB::table('judges')->where('id', $judgeId)->value(self::COL);

            // +refund -apply aniq atomar formula bilan
            DB::update(
                'UPDATE judges SET ' . self::COL . ' = ' . self::COL . ' + ? - ? WHERE id = ?',
                [$refund, $apply, $judgeId]
            );

            $after = (int) DB::table('judges')->where('id', $judgeId)->value(self::COL);

            Log::info('SCORE:fullReplace', compact('judgeId','refund','apply','before','after','trace','tag'));
        });
    }
}
