<?php

namespace App\Models;

use App\Services\ScoreEngine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use mysql_xdevapi\DatabaseObject;

class Proceeding extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'judge_id',
        'issued_at',
        'stage',
        'auto_judge_name',
        'auto_court_name',
        'auto_court_specialty',
        'auto_court_type',
        'auto_position_category',
        'auto_region',
        'type_of_decision_id',
        'job_category_id',
        'manual_number',
        'parties',
        'summary',
        'file'

    ];
    protected $casts = [
        'issued_at' => 'date',
    ];

    public const TYPE_LABELS = [
        'first' => 'Биринчи инстанция',
        'appeal' => 'Апелляция',
        'cassation' => 'Кассация',
        'taftish1' => 'Тафтиш-1',
        'taftish2' => 'Тафтиш-2',
        'taftish3' => 'Тафтиш-3',
    ];

    public const STAGE_FLOW = [
        'first' => ['appeal'],
        'appeal' => ['cassation'],
        'cassation' => ['taftish1'],
        'taftish1' => ['taftish2'],
        'taftish2' => ['taftish3'],
        'taftish3' => [],
    ];

    public function judges()
    {
        return $this->belongsTo(\App\Models\Judges::class, 'judge_id', 'id'); // UUID bo'lsa ham ok
    }

    public function panel()
    {
        return $this->hasMany(ProceedingJudge::class);
    }

    public function scores()
    {
        return $this->hasMany(ProceedingScore::class);
    }

    public function applied()
    {
        return $this->hasMany(AppliedPenalty::class);
    }

    // helper: is first?
    public function isFirst(): bool
    {
        return $this->type === 'first';
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_proceeding_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_proceeding_id');
    }

    public function appealCassations()
    {
        return $this->hasMany(\App\Models\AppealCassation::class, 'proceeding_id');
    }

    public function typeOfDecision()
    {
        return $this->belongsTo(\App\Models\TypeOfDecision::class, 'type_of_decision_id');
    }

    public function jobCategory()
    {
        return $this->belongsTo(\App\Models\JobCategory::class, 'job_category_id');
    }

    public function appealCassation()
    {
        return $this->hasOne(\App\Models\AppealCassation::class, 'proceeding_id');
    }

    public function appeal()
    {
        return $this->hasOne(\App\Models\AppealCassation::class)
            ->where('kind', 'appeal');
    }

    public function cassation()
    {
        return $this->hasOne(\App\Models\AppealCassation::class)
            ->where('kind', 'cassation');
    }

    public function taftishOne()
    {
        return $this->hasOne(\App\Models\TaftishOne::class);
    }

    public function taftishTwo()
    {
        // AC orqali ham ko‘tarib kelishingiz mumkin, lekin to‘g‘ridan ham bo‘lishi mumkin
        return $this->hasOne(TaftishTwo::class);
    }
    public static function applyTaftish1Effects(Proceeding $p, AppealCassation $ac, ?int $fiReasonId, ?int $acReasonId): void
    {
        $applied = (int)($ac->applied_score ?? 0);
        if ($applied <= 0) return;

        // 1) 1-instansiya foydasiga (fi_reason_id tanlangan) -> refund
        if ($fiReasonId && $p->judge_id) {
            Judges::where('id', $p->judge_id)->update([
                'quality_score' => DB::raw('quality_score + ' . $applied),
            ]);
        }

        // (Agar Taftish-1 da AC paneldan ayirish ham kerak bo‘lsa, shu yerda keyin qo‘shamiz)
    }

    /** Taftish-1 effektlarini bekor qilish (update/delete vaqtida rollback) */
    public static function revertTaftish1Effects(Proceeding $p, AppealCassation $ac, ?int $oldFiReasonId, ?int $oldAcReasonId): void
    {
        $applied = (int)($ac->applied_score ?? 0);
        if ($applied <= 0) return;

        // oldin refund berilgan bo‘lsa — qaytarib olamiz
        if ($oldFiReasonId && $p->judge_id) {
            Judges::where('id', $p->judge_id)->update([
                'quality_score' => DB::raw('GREATEST(0, quality_score - ' . $applied . ')'),
            ]);
        }
    }
    public function revertAppliedScores(): void
    {
        // 1) Oldin shu source uchun reversal yozuvlar bor-yo‘qligini tekshirib, idempotent qiling
        $hasReversal = DB::table('judge_score_ledgers')
            ->where('source_type', self::class)
            ->where('source_id', $this->id)
            ->where('delta', '>', 0) // shart ixtiyoriy: masalan reversal’larni note bo‘yicha ham ajratishingiz mumkin
            ->exists();

        if ($hasReversal) {
            return; // allaqachon qaytarilgan bo‘lsa, takrorlamaymiz
        }

        // 2) Asl ledger yozuvlarini olib, har birini teskari qilib qaytaramiz
        $rows = DB::table('judge_score_ledgers')
            ->where('source_type', self::class)
            ->where('source_id', $this->id)
            ->get();

        foreach ($rows as $row) {
            // Teskari delta
            $reverse = -1 * (int)$row->delta;

            // Judge ballini yangilash
            DB::table('judges')->where('id', $row->judge_id)->update([
                // quality_score ni teskari delta ga o‘zgartiramiz
                'quality_score' => DB::raw("quality_score + ({$reverse})"),
            ]);

            // Reversal ledger yozuvini qo‘shamiz
            DB::table('judge_score_ledgers')->insert([
                'judge_id'    => $row->judge_id,
                'source_type' => self::class,
                'source_id'   => $this->id,
                'delta'       => $reverse,
                'note'        => 'Revert on delete: proceeding #' . $this->id,
                'created_at'  => now(),
            ]);
        }
    }
    public function getDaysLeftAttribute(): ?int
    {
        $raw = $this->getAttribute('issued_at');
        if (!$raw) return null;

        // cast bo'lmasa ham xavfsiz parse
        $issued = $raw instanceof Carbon ? $raw : Carbon::parse($raw);
        $target = $issued->copy()->addYear()->startOfDay();
        $today  = now('Asia/Tashkent')->startOfDay();

        // signed farq (manfiy bo‘lishi mumkin)
        return $today->diffInDays($target, false);
    }

    public function getYechilishKuniAttribute(): ?string
    {
        $raw = $this->getAttribute('issued_at');
        if (!$raw) return null;

        $issued = $raw instanceof Carbon ? $raw : Carbon::parse($raw);
        return $issued->copy()->addYear()->format('Y-m-d');
    }

    public function judgeIsFirstInstance(?string $judgeId): bool
    {
        return $this->judge_id === $judgeId;
    }

}
