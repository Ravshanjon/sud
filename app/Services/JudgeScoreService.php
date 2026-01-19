<?php
 namespace App\Services;

use App\Models\Judges;
use App\Models\Proceeding;
use Illuminate\Support\Facades\DB;

class JudgeScoreService
{
    public static function apply(Proceeding $proc, int $amount): void
    {
        DB::table('judges')
            ->where('id', $proc->judge_id)
            ->update([
                'quality_score' => DB::raw("quality_score + ($amount)")
            ]);
    }
}
