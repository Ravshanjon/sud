<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TaftishOne extends Model
{
    use HasUuids;

    public $incrementing = false;
    protected $guarded = [];

    public $table = 'taftish_ones';

    protected $casts = [
        'decided_at' => 'date:Y-m-d', // DB’ga to‘g‘ri yozish/oqish
        't1_applied_score_preview' => 'integer',
    ];
    protected $keyType = 'string';

    protected $fillable = [
        'proceeding_id',
        'appeal_cassation_id',
        'decided_at',
        'ac_judge_a_id',
        'ac_judge_b_id',
        'ac_judge_c_id',
        'judge_a_id',
        'judge_b_id',
        'judge_c_id',
        'rapporteur_judge_id',
        'fi_instance_id',
        'fi_reason_id', 'fi_refund_score',
        'ac_instance_id', 'ac_reason_id',
        'ac_penal_rapporteur', 'ac_penal_b', 'ac_penal_c',
        'file_path',
        't1_applied_score_preview',
    ];


    public function judge()
    {
        return $this->belongsTo(Judges::class, 'judge_id');
    }

    // ------- Helpers -------
    protected function firstJudgeId(): ?string
    {
        return $this->proceeding?->judge_id; // 1-instansiya sudyasi
    }

    protected function adjustJudge(?string $judgeId, int $delta): void
    {
        if (!$judgeId || $delta === 0) return;
        $op = $delta > 0 ? '+' . $delta : (string)$delta;
        Judges::where('id', $judgeId)->update([
            'quality_score' => DB::raw('GREATEST(0, quality_score ' . $op . ')'),
        ]);
    }

    protected function scoreOf(?int $reasonId): int
    {
        if (!$reasonId) return 0;
        return (int)(Reason::whereKey($reasonId)->value('score') ?? 0);
    }

    // ------- Effects (OLD -> cancel) -------

    /** Eski effektlarni bekor qilish: AC.applied_scoredagi amaldagi qiymatga tayangan holda */
    public function revertFromOriginal(): void
    {
        $orig = (object)$this->getOriginal();
        $ac = $this->appealCassation()->first();
        if (!$ac) return;

        $curr = (int)$ac->applied_score; // oxirgi qo‘llangan ball
        $first = $this->firstJudgeId();

        // Agar oldin FI bo‘lgan bo‘lsa — 1-inst sudyaga berilgan (yoki qaytarilgan) miqdorni bekor qilamiz
        if (!empty($orig->fi_reason_id) && $first && $curr > 0) {
            // Oldingi oqimda FI bo‘lsa, 1-inst sudyada "curr" darajada o‘zgarish bo‘lgan — uni qaytarib tashlaymiz
            // (FI scenariyida curr butunlay 1-inst sudyaga tegishli)
            $this->adjustJudge($first, -$curr); // agar avval +curr qo‘yilgan bo‘lsa, −curr; agar −curr bo‘lgan bo‘lsa, +curr qilish uchun applyCurrent() hal qiladi.
        }

        // Agar oldin AC bo‘lgan bo‘lsa — panelga taqsimlangan jazoni qaytaramiz:
        if (!empty($orig->ac_reason_id) && $curr > 0) {
            $rap = $ac->rapporteur_judge_id;
            $a = $ac->judge_a_id;
            $b = $ac->judge_b_id;

            // Rapporteur — to‘liq
            $this->adjustJudge($rap, +$curr);

            // A va B — teng bo‘linadi
            $halfA = intdiv($curr, 2);
            $halfB = $curr - $halfA;
            $this->adjustJudge($a, +$halfA);
            $this->adjustJudge($b, +$halfB);
        }
    }

    // ------- Effects (NEW -> apply) -------

    /** Yangi holatni qo‘llash: FI bo‘lsa 1-inst sudya, AC bo‘lsa panelga bo‘lib */
    public function applyCurrent(): void
    {
        $ac = $this->appealCassation()->first();
        if (!$ac) return;

        $first = $this->firstJudgeId();

        // 1) FI tanlangan bo‘lsa: 1-inst sudyadan to‘liq
        if (!empty($this->fi_reason_id) && $first) {
            $new = $this->scoreOf($this->fi_reason_id);

            // Avval AC.applied_score bo‘yicha 1-inst sudyadan REFUND qilish (AC yaratilganda ayirilgan miqdor qaytsin):
            $prev = (int)$ac->applied_score;
            if ($prev > 0) {
                $this->adjustJudge($first, +$prev);
            }

            // Endi Taftish-1 da tanlangan FI sababi bo‘yicha YANGI miqdorni to‘liq AYIRAMIZ:
            if ($new > 0) {
                $this->adjustJudge($first, -$new);
            }

            // AC’ni ham “oxirgi natija”ga moslab qo‘yamiz
            $ac->applied_score = $new;
            $ac->instance_id = $this->fi_instance_id ?: $ac->instance_id;
            $ac->reason_id = $this->fi_reason_id ?: $ac->reason_id;
            $ac->save();
        }

        // 2) AC tanlangan bo‘lsa: panelga taqsimlab jazoni qo‘llash
        if (!empty($this->ac_reason_id)) {
            $new = $this->scoreOf($this->ac_reason_id);

            if ($new > 0) {
                $rap = $ac->rapporteur_judge_id;
                $a = $ac->judge_a_id;
                $b = $ac->judge_b_id;

                // Rapporteur — to‘liq
                $this->adjustJudge($rap, -$new);

                // A va B — teng bo‘linadi
                $halfA = intdiv($new, 2);
                $halfB = $new - $halfA;
                if ($halfA > 0) $this->adjustJudge($a, -$halfA);
                if ($halfB > 0) $this->adjustJudge($b, -$halfB);
            }

            // AC oxirgi natija sifatida yangilanadi
            $ac->applied_score = $new;
            $ac->instance_id = $this->ac_instance_id ?: $ac->instance_id;
            $ac->reason_id = $this->ac_reason_id ?: $ac->reason_id;
            $ac->save();
        }
    }

    // ------- Effects (DELETE -> revert current) -------

    /** Joriy holatni bekor qilish (delete va h.k.) */
    public function revertCurrent(): void
    {
        $ac = $this->appealCassation()->first();
        if (!$ac) return;

        $curr = (int)$ac->applied_score;
        $first = $this->firstJudgeId();

        // Agar FI holati bor edi — 1-inst sudyadan ayirilgan miqdorni qaytaramiz
        if (!empty($this->fi_reason_id) && $first && $curr > 0) {
            $this->adjustJudge($first, +$curr);
        }

        // Agar AC holati bor edi — paneldan ayirilganni qaytaramiz
        if (!empty($this->ac_reason_id) && $curr > 0) {
            $rap = $ac->rapporteur_judge_id;
            $a = $ac->judge_a_id;
            $b = $ac->judge_b_id;

            $this->adjustJudge($rap, +$curr);
            $halfA = intdiv($curr, 2);
            $halfB = $curr - $halfA;
            $this->adjustJudge($a, +$halfA);
            $this->adjustJudge($b, +$halfB);
        }
    }

    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (empty($m->id)) $m->id = (string)Str::uuid();
        });
        static::deleting(function ($model) {
            if ($model->proceeding_id) {
                $proc = Proceeding::find($model->proceeding_id);
                if ($proc) \App\Services\ProceedingScoring::deleteStage($proc, 't1');
            }
        });
    }

    // ------- Relations -------
    public function proceeding()
    {
        return $this->belongsTo(Proceeding::class);
    }

    public function appealCassation()
    {
        return $this->belongsTo(AppealCassation::class, 'appeal_cassation_id');
    }

    public function fiInstance()
    {
        return $this->belongsTo(Instance::class, 'fi_instance_id');
    }

    public function fiReason()
    {
        return $this->belongsTo(Reason::class, 'fi_reason_id');
    }

    public function acInstance()
    {
        return $this->belongsTo(Instance::class, 'ac_instance_id');
    }

    public function acReason()
    {
        return $this->belongsTo(Reason::class, 'ac_reason_id');
    }

    public function setDecidedAtAttribute($value): void
    {
        if (empty($value)) {
            $this->attributes['decided_at'] = null;
            return;
        }

        // Avval d.m.Y (sizning formangiz), bo‘lmasa umumiy parse
        $date = null;
        try {
            $date = Carbon::createFromFormat('d.m.Y', $value);
        } catch (\Throwable) {
            try {
                $date = Carbon::parse($value);
            } catch (\Throwable) {
            }
        }
        $this->attributes['decided_at'] = $date ? $date->format('Y-m-d') : null;
    }
    public function panelJudges(): array
    {
        return array_filter([
            $this->ac_judge_a_id,
            $this->ac_judge_b_id,
            $this->ac_judge_c_id,
        ]);
    }
}

