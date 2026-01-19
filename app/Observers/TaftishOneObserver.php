<?php
// app/Observers/TaftishOneObserver.php
namespace App\Observers;

use App\Models\TaftishOne;
use App\Models\AppealCassation;
use App\Models\Reason;
use App\Support\Score;
use Illuminate\Support\Facades\DB;

class TaftishOneObserver
{
    public function saved(TaftishOne $t1): void
    {
        DB::transaction(function () use ($t1) {
            $ac = AppealCassation::lockForUpdate()->find($t1->appeal_cassation_id);
            if (! $ac || ! $ac->applied_to_judge_id) return;

            $judgeId = $ac->applied_to_judge_id;
            $old     = (int) ($ac->applied_score ?? 0);
            $new     = (int) (Reason::whereKey($t1->ac_reason_id)->value('score') ?? 0);

            // AC ni T1 natijasiga tenglaymiz
            if ($t1->ac_instance_id) $ac->instance_id = $t1->ac_instance_id;
            if ($t1->ac_reason_id)   $ac->reason_id   = $t1->ac_reason_id;
            $ac->applied_score = $new;
            $ac->save();

            // ❗ Eski olinganni qaytar + yangisini ayir
            Score::replaceOnJudgeQualityRemaining($judgeId, $old, $new);
        });
    }
}
