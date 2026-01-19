<?php
// app/Observers/TaftishTwoObserver.php
namespace App\Observers;

use App\Models\TaftishTwo;
use App\Models\AppealCassation;
use App\Models\Reason;
use App\Support\Score;
use Illuminate\Support\Facades\DB;

class TaftishTwoObserver
{
    public function saved(TaftishTwo $t2): void
    {
        DB::transaction(function () use ($t2) {
            $ac = AppealCassation::lockForUpdate()->find($t2->appeal_cassation_id);
            if (! $ac || ! $ac->applied_to_judge_id) return;

            $judgeId = $ac->applied_to_judge_id;
            $old     = (int) ($ac->applied_score ?? 0);
            $new     = (int) (Reason::whereKey($t2->ac_reason_id)->value('score') ?? 0);

            if ($t2->ac_instance_id) $ac->instance_id = $t2->ac_instance_id;
            if ($t2->ac_reason_id)   $ac->reason_id   = $t2->ac_reason_id;
            $ac->applied_score = $new;
            $ac->save();

            Score::replaceOnJudgeQualityRemaining($judgeId, $old, $new);
        });
    }
}
