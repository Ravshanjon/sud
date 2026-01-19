<?php
// app/Observers/PresidencyObserver.php
namespace App\Observers;

use App\Models\Presidency;
use App\Models\AppealCassation;
use App\Models\Reason;
use App\Support\Score;
use Illuminate\Support\Facades\DB;

class PresidencyObserver
{
    public function saved(Presidency $p): void
    {
        DB::transaction(function () use ($p) {
            $ac = null;
            if ($p->appeal_cassation_id) {
                $ac = AppealCassation::lockForUpdate()->find($p->appeal_cassation_id);
            } elseif ($p->proceeding_id) {
                $ac = AppealCassation::lockForUpdate()->where('proceeding_id', $p->proceeding_id)->first();
            }
            if (! $ac || ! $ac->applied_to_judge_id) return;

            $judgeId = $ac->applied_to_judge_id;
            $old     = (int) ($ac->applied_score ?? 0);

            // Yangi natija manbasi: prioritet — to'g'ridan-to'g'ri pres score, bo'lmasa reason.score
            $new = (int) ($p->ac_applied_score ?? 0);
            if (!$new && $p->ac_reason_id) {
                $new = (int) (Reason::whereKey($p->ac_reason_id)->value('score') ?? 0);
            }

            if ($p->ac_instance_id) $ac->instance_id = $p->ac_instance_id;
            if ($p->ac_reason_id)   $ac->reason_id   = $p->ac_reason_id;
            $ac->applied_score = $new;
            $ac->save();

            Score::replaceOnJudgeQualityRemaining($judgeId, $old, $new);
        });
    }
}
