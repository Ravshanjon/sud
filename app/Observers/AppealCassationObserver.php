<?php
// app/Observers/TaftishTwoObserver.php
namespace App\Observers;

use App\Models\AppealCassation;
use App\Models\Reason;
use App\Models\TaftishTwo;
use App\Support\Score;
use Illuminate\Support\Facades\DB;

class AppealCassationObserver
{
    public function deleting(AppealCassation $ac): void
    {
        $old = (int) ($ac->applied_score ?? 0);
        $judgeId = $ac->applied_to_judge_id;
        if ($judgeId) {
            Score::replaceOnJudgeQualityRemaining($judgeId, $old, 0);
        }
    }
}
