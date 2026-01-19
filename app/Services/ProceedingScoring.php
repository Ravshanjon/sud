<?php

namespace App\Services;

use App\Models\AppealCassation;
use App\Models\Presidency;
use App\Models\Proceeding;
use App\Models\Reason;
use App\Models\ScoreActivity;
use App\Models\TaftishOne;
use App\Models\TaftishTwo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProceedingScoring
{
    // Тафтиш-2 логикаси
    public static function deleteProceeding(Proceeding $proc): void
    {
        DB::transaction(function () use ($proc) {

            // 🔥 PANEL STAGELAR (avval)
            self::refundT1T2ACPanel($proc); // eski T1/T2/AC panel refund
            self::refundT2ACPanel($proc);
            self::refundT1Panel($proc);

            // 🔥 ASOSIY STAGELAR
            self::refundT2($proc);
            self::refundT1($proc);
            self::refundAC($proc);

            // 🔥 PRESIDENCY BALLARNI REFUND QILISH
            self::refundBeforePresidency($proc);

            // 🔥 DOMAIN JADVALLAR
            AppealCassation::where('proceeding_id', $proc->id)->delete();
            TaftishOne::where('proceeding_id', $proc->id)->delete();
            TaftishTwo::where('proceeding_id', $proc->id)->delete();
            Presidency::where('proceeding_id', $proc->id)->delete();

            // 🔥 PROCEEDING
            $proc->delete();
        });
    }

    // Аппелация-кассация логикаси
    public static function saveAC(Proceeding $proc, string $kind, array $payload): void
    {
        DB::transaction(function () use ($proc, $kind, $payload) {

            // 1️⃣ Reason → score
            $reasonId = $payload['reason_id'] ?? null;
            if (!$reasonId) {
                throw ValidationException::withMessages([
                    'reason_id' => 'Reason majburiy',
                ]);
            }

            $reasonScore = Reason::where('id', $reasonId)->value('score');
            if (!is_numeric($reasonScore)) {
                throw ValidationException::withMessages([
                    'reason_id' => 'Reason score topilmadi',
                ]);
            }

            $delta = -abs((float)$reasonScore);

            // 2️⃣ AC DATA saqlanadi
            $ac = AppealCassation::firstOrNew([
                'proceeding_id' => $proc->id,
                'kind' => $kind,
            ]);

            if (!$ac->exists) {
                $ac->id = (string)Str::uuid();
            }

            $ac->fill([
                'reason_id' => $reasonId,
                'heard_at' => $payload['heard_at'],
                'region' => $payload['region_id'],
                'judge_a_id' => $payload['judge_a_id'] ?? null,
                'judge_b_id' => $payload['judge_b_id'] ?? null,
                'judge_c_id' => $payload['judge_c_id'] ?? null,
                'applied_score' => abs($delta),
            ]);
            $ac->save();

            // 3️⃣ 🔁 OLD AC BALLINI TO‘LIQ REFUND
            $oldRows = ScoreActivity::where('proceeding_id', $proc->id)
                ->where('stage', 'ac')
                ->get();

            foreach ($oldRows as $row) {
                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$row->delta})"),
                    ]);
                $row->delete();
            }

            // 4️⃣ ✅ YANGI AC BALLI (1-INSTANSIYA)
            ScoreActivity::create([
                'id' => (string)Str::uuid(),
                'proceeding_id' => $proc->id,
                'stage' => 'ac',
                'judge_id' => $proc->judge_id,
                'delta' => $delta,
                'meta' => [
                    'reason_id' => $reasonId,
                    'kind' => $kind,
                ],
            ]);

            DB::table('judges')
                ->where('id', $proc->judge_id)
                ->update([
                    'quality_score' => DB::raw("quality_score + ({$delta})"),
                ]);
        });
    }

    private static function refundAC(Proceeding $proc): void
    {
        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 'ac') // ❗ faqat ac
            ->each(function (ScoreActivity $row) {
                $delta = (float)$row->delta;

                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$delta})"),
                    ]);

                $row->delete();
            });
    }

    private static function refundT1Panel(Proceeding $proc): void
    {
        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't1_ac_panel')
            ->each(function (ScoreActivity $row) {
                $delta = (float)$row->delta;

                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$delta})"),
                    ]);

                $row->delete();
            });
    }

    private static function refundT1(Proceeding $proc): void
    {
        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't1') // ❗ faqat t1
            ->each(function (ScoreActivity $row) {
                $delta = (float)$row->delta;

                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$delta})"),
                    ]);

                $row->delete();
            });
    }

    private static function refundStage(Proceeding $proc, string $stage): void
    {
        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', $stage)
            ->each(function (ScoreActivity $row) {

                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$row->delta})"),
                    ]);

                $row->delete();
            });
    }

    // Тафтиш-2 логикаси
    public static function saveT1(Proceeding $proc, array $payload): void
    {
        $ac = AppealCassation::where('proceeding_id', $proc->id)->first();

        TaftishOne::updateOrCreate(
            [
                'proceeding_id' => $proc->id,
                'appeal_cassation_id' => $ac?->id,
            ],
            [
                'decided_at' => $payload['decided_at'] ?? null,

                'fi_instance_id' => $payload['fi_instance_id'] ?? null,
                'fi_reason_id' => $payload['fi_reason_id'] ?? null,

                'ac_instance_id' => $payload['ac_instance_id'] ?? null,
                'ac_reason_id' => $payload['ac_reason_id'] ?? null,

                'ac_judge_a_id' => $payload['ac_judge_a_id'] ?? null,
                'ac_judge_b_id' => $payload['ac_judge_b_id'] ?? null,
                'ac_judge_c_id' => $payload['ac_judge_c_id'] ?? null,

                'file_path' => $payload['file_path'] ?? null,
            ]
        );


        if (!empty($payload['fi_reason_id'])) {

            // 🔥 AC ni to‘liq bekor qilamiz
            self::refundAC($proc);
            self::refundT1Panel($proc);
            self::refundT1($proc);

            // rollback eski T1
            ScoreActivity::where('proceeding_id', $proc->id)
                ->where('stage', 't1')
                ->each(function (ScoreActivity $row) {
                    DB::table('judges')
                        ->where('id', $row->judge_id)
                        ->update([
                            'quality_score' => DB::raw(
                                "quality_score - ({$row->delta})"
                            ),
                        ]);
                    $row->delete();
                });

            $score = abs(
                (float)Reason::whereKey($payload['fi_reason_id'])->value('score')
            );

            $delta = -$score;

            ScoreActivity::create([
                'id' => (string)Str::uuid(),
                'proceeding_id' => $proc->id,
                'stage' => 't1',
                'judge_id' => $proc->judge_id, // 🔒 faqat FI sudya
                'delta' => $delta,
                'meta' => [
                    'reason_id' => $payload['fi_reason_id'],
                    'from' => 'taftish-1',
                ],
            ]);

            DB::table('judges')
                ->where('id', $proc->judge_id)
                ->update([
                    'quality_score' => DB::raw(
                        "quality_score + ({$delta})"
                    ),
                ]);
        }

        // ===============================
        // T1 → AC PANEL SCORING
        // ===============================
        if (!empty($payload['ac_reason_id'])) {
            self::refundT1Panel($proc);
            $ac = AppealCassation::where('proceeding_id', $proc->id)
                ->firstOrFail();

            // rollback eski panel
            ScoreActivity::where('proceeding_id', $proc->id)
                ->where('stage', 't1_ac_panel')
                ->each(function (ScoreActivity $row) {
                    DB::table('judges')
                        ->where('id', $row->judge_id)
                        ->update([
                            'quality_score' => DB::raw(
                                "quality_score - ({$row->delta})"
                            ),
                        ]);
                    $row->delete();
                });

            $score = abs(
                (float)Reason::whereKey($payload['ac_reason_id'])->value('score')
            );

            $panelJudges = collect([
                $ac->judge_a_id,
                $ac->judge_b_id,
                $ac->judge_c_id,
            ])
                ->filter()
                ->unique()
                ->reject(fn($id) => $id === $proc->judge_id) // ❌ FI sudya yo‘q
                ->values();

            foreach ($panelJudges as $index => $judgeId) {

                $delta = $index === 0
                    ? -$score
                    : -($score / 2);

                ScoreActivity::create([
                    'id' => (string)Str::uuid(),
                    'proceeding_id' => $proc->id,
                    'stage' => 't1_ac_panel',
                    'judge_id' => $judgeId,
                    'delta' => $delta,
                    'meta' => [
                        'reason_id' => $payload['ac_reason_id'],
                        'from' => 'taftish-1',
                    ],
                ]);

                DB::table('judges')
                    ->where('id', $judgeId)
                    ->update([
                        'quality_score' => DB::raw(
                            "quality_score + ({$delta})"
                        ),
                    ]);
            }
        }
    }


    // Тафтиш-2 логикаси
    private static function refundT1ForT2(Proceeding $proc): void
    {
        Log::info('T2: refunding T1 (FI judge)', [
            'proceeding_id' => $proc->id,
            'judge_id' => $proc->judge_id,
        ]);

        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't1')                 // ✅ FAQAT T1
            ->where('judge_id', $proc->judge_id)   // ✅ FAQAT 1-instansiya
            ->each(function (ScoreActivity $row) {

                $delta = (float)$row->delta;

                // 🔁 Ballni qaytarish
                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$delta})"),
                    ]);

                Log::info('T2: T1 refunded', [
                    'judge_id' => $row->judge_id,
                    'delta' => $delta,
                ]);

                // ❌ T1 yozuvni o‘chiramiz
                $row->delete();
            });
    }

    private static function refundT2(Proceeding $proc): void
    {
        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't2')
            ->each(function (ScoreActivity $row) {
                $delta = (float)$row->delta;

                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw("quality_score - ({$delta})"),
                    ]);

                $row->delete();
            });
    }

    private static function refundT2ACPanel(Proceeding $proc): void
    {

        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't2_ac_panel') // 🔒 FAQAT SHU
            ->each(function (ScoreActivity $row) {
                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw(
                            'quality_score - (' . $row->delta . ')'
                        ),
                    ]);
                $row->delete();
            });
    }

    private static function refundT1ACPanelForT2(Proceeding $proc): void
    {

        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't1_ac_panel') // 🔒 FAQAT SHU
            ->each(function (ScoreActivity $row) {
                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw(
                            'quality_score - (' . $row->delta . ')'
                        ),
                    ]);
                $row->delete();
            });
    }

    private static function applyT2OnT1Panel(
        Proceeding $proc,
        array      $payload
    ): void
    {

        if (empty($payload['t1_reason_id'])) {
            return;
        }

        // Taftish-1 yozuvi (panel sudyalari shu yerda)
        $t1 = TaftishOne::where('proceeding_id', $proc->id)->first();
        if (!$t1) {
            return;
        }

        $score = abs(
            (float)Reason::whereKey($payload['t1_reason_id'])->value('score')
        );

        $panelJudges = collect([
            $t1->ac_judge_a_id, // ma’ruzachi
            $t1->ac_judge_b_id,
            $t1->ac_judge_c_id,
        ])->filter()->values();

        foreach ($panelJudges as $index => $judgeId) {

            // 100 / 50 / 50
            $delta = $index === 0
                ? -$score
                : -($score / 2);

            ScoreActivity::create([
                'id' => (string)Str::uuid(),
                'proceeding_id' => $proc->id,
                'judge_id' => $judgeId,
                'stage' => 't1_t2_ac_panel',
                'delta' => $delta,
                'meta' => [
                    'from' => 'taftish-2',
                    'source' => 'taftish-1',
                    'reason_id' => $payload['t1_reason_id'],
                ],
            ]);

            DB::table('judges')
                ->where('id', $judgeId)
                ->update([
                    'quality_score' => DB::raw(
                        'quality_score + (' . $delta . ')'
                    ),
                ]);
        }
    }

    private static function refundT1T2ACPanel(Proceeding $proc): void
    {
        ScoreActivity::where('proceeding_id', $proc->id)
            ->where('stage', 't1_t2_ac_panel')
            ->each(function (ScoreActivity $row) {

                $delta = (float)$row->delta;

                DB::table('judges')
                    ->where('id', $row->judge_id)
                    ->update([
                        'quality_score' => DB::raw(
                            "quality_score - ({$delta})"
                        ),
                    ]);

                $row->delete();
            });
    }

    private static function applySingleScore(
        Proceeding $proc,
        string     $judgeId,
        string     $stage,
        float|int  $delta,
        array      $meta = []
    ): void
    {
        // ❌ 0 bo‘lsa yozmaymiz
        if ($delta == 0) {
            return;
        }

        ScoreActivity::create([
            'id' => (string)Str::uuid(),
            'proceeding_id' => $proc->id,
            'judge_id' => $judgeId,
            'stage' => $stage,
            'delta' => $delta,
            'meta' => $meta,
        ]);

        // ⚠️ delta manfiy bo‘lsa ham shu ko‘rinishda qo‘shiladi
        DB::table('judges')
            ->where('id', $judgeId)
            ->update([
                'quality_score' => DB::raw("quality_score + ({$delta})"),
            ]);
    }

    private static function applyT2ACPanel(
        Proceeding      $proc,
        AppealCassation $ac,
        array           $payload
    ): void
    {
        if (empty($payload['ac_reason_id'])) {
            return;
        }

        $score = abs(
            (float)Reason::whereKey($payload['ac_reason_id'])->value('score')
        );

        // AC panel sudyalari
        $panelJudges = collect([
            $ac->judge_a_id,
            $ac->judge_b_id,
            $ac->judge_c_id,
        ])
            ->filter()
            ->unique()
            ->values();

        foreach ($panelJudges as $index => $judgeId) {

            // 100 / 50 / 50
            $delta = $index === 0
                ? -$score
                : -($score / 2);

            ScoreActivity::create([
                'id' => (string)Str::uuid(),
                'proceeding_id' => $proc->id,
                'judge_id' => $judgeId,
                'stage' => 't2_ac_panel',   // 🔴 MUHIM
                'delta' => $delta,
                'meta' => [
                    'from' => 'taftish-2',
                    'source' => 'appeal_cassation',
                    'reason_id' => $payload['ac_reason_id'],
                ],
            ]);

            DB::table('judges')
                ->where('id', $judgeId)
                ->update([
                    'quality_score' => DB::raw(
                        "quality_score + ({$delta})"
                    ),
                ]);
        }
    }

    public static function saveT2(Proceeding $proc, array $payload): void
    {

        DB::transaction(function () use ($proc, $payload) {

            // ==================================================
            // 0️⃣ ASOSIY DATA
            // ==================================================
            $ac = AppealCassation::where('proceeding_id', $proc->id)->firstOrFail();
            $t1 = TaftishOne::where('proceeding_id', $proc->id)->first();

            // ==================================================
            // 1️⃣ ESKI SCORE'LARNI TOZALAYMIZ
            // ==================================================
            // ❌ T1 bosqichi endi yo‘q
            self::refundStage($proc, 't1');
            self::refundStage($proc, 't1_ac_panel');

            // 🔁 T2 qayta save bo‘lsa
            self::refundStage($proc, 't2');
            self::refundStage($proc, 't2_ac_panel');
            self::refundStage($proc, 't1_t2_ac_panel');

            // ==================================================
            // 2️⃣ T2 → 1-INSTANSIYA (1 TA)
            // ==================================================
            if (!empty($payload['fi_reason_id'])) {

                $score = abs(
                    (int)Reason::whereKey($payload['fi_reason_id'])->value('score')
                );

                self::applySingleScore(
                    $proc,
                    $proc->judge_id,
                    't2',
                    -$score,
                    [
                        'from' => 'taftish-2',
                        'reason_id' => $payload['fi_reason_id'],
                    ]
                );
            }

            // ==================================================
            // 3️⃣ T2 → AC PANEL (3 TA)
            // ==================================================
            if (!empty($payload['ac_reason_id'])) {

                $score = abs(
                    (int)Reason::whereKey($payload['ac_reason_id'])->value('score')
                );

                collect([
                    $ac->judge_a_id,
                    $ac->judge_b_id,
                    $ac->judge_c_id,
                ])
                    ->filter()
                    ->unique()
                    ->values()
                    ->each(function ($judgeId, $i) use ($proc, $score, $payload) {

                        $delta = $i === 0 ? -$score : -($score / 2);

                        self::applySingleScore(
                            $proc,
                            $judgeId,
                            't2_ac_panel',
                            $delta,
                            [
                                'from' => 'taftish-2',
                                'source' => 'appeal_cassation',
                                'reason_id' => $payload['ac_reason_id'],
                            ]
                        );
                    });
            }

            // ==================================================
            // 4️⃣ 🔥 T2 → T1 PANEL (FAFAQAT TaftishOne DAN)
            // ==================================================
            $t1 = TaftishOne::where('proceeding_id', $proc->id)->first();

            if (
                $t1 &&
                !empty($payload['t1_reason_id']) &&
                $t1->ac_judge_a_id &&
                $t1->ac_judge_b_id &&
                $t1->ac_judge_c_id
            ) {

                // ❗️ MUHIM: payload DAN OLYAPMIZ
                $score = abs(
                    (int)Reason::whereKey($payload['t1_reason_id'])->value('score')
                );

                collect([
                    $t1->ac_judge_a_id,
                    $t1->ac_judge_b_id,
                    $t1->ac_judge_c_id,
                ])
                    ->values()
                    ->each(function ($judgeId, $i) use ($proc, $score, $payload) {

                        $delta = $i === 0 ? -$score : -($score / 2);

                        self::applySingleScore(
                            $proc,
                            $judgeId,
                            't1_t2_ac_panel',
                            $delta,
                            [
                                'from' => 'taftish-2',
                                'source' => 'payload',
                                'reason_id' => $payload['t1_reason_id'],
                            ]
                        );
                    });
            }

            // ==================================================
            // 5️⃣ FACT SAQLASH (TaftishTwo)
            // ==================================================
            TaftishTwo::updateOrCreate(

                ['appeal_cassation_id' => $ac->id],
                [
                    'proceeding_id' => $proc->id,
                    'decided_at' => $payload['decided_at'] ?? null,

                    'fi_instance_id' => $payload['fi_instance_id'] ?? null,
                    'fi_reason_id' => $payload['fi_reason_id'] ?? null,

                    'ac_instance_id' => $payload['ac_instance_id'] ?? null,
                    'ac_reason_id' => $payload['ac_reason_id'] ?? null,

                    // 🔒 FAQAT TaftishOne DAN
                    't1_instance_id' => $payload['t1_instance_id'] ?? null,
                    't1_reason_id' => $payload['t1_reason_id'] ?? null,

                    't2_judge_a_id' => $payload['judge_a_id'] ?? null,
                    't2_judge_b_id' => $payload['judge_b_id'] ?? null,
                    't2_judge_c_id' => $payload['judge_c_id'] ?? null,
                ]
            );

            // ==================================================
            // 6️⃣ YAKUNIY TEKSHIRUV
            // ==================================================
            $final = ScoreActivity::where('proceeding_id', $proc->id)
                ->select('stage', DB::raw('count(*) as c'))
                ->groupBy('stage')
                ->pluck('c', 'stage')
                ->toArray();

            if (
                ($final['t2'] ?? 0) !== 1 ||
                ($final['t2_ac_panel'] ?? 0) !== 3 ||
                ($final['t1_t2_ac_panel'] ?? 0) !== 3
            ) {
                logger()->error('❌ SAVE_T2 INVALID STATE', [
                    'EXPECTED' => [
                        't2' => 1,
                        't2_ac_panel' => 3,
                        't1_t2_ac_panel' => 3,
                    ],
                    'ACTUAL' => $final,
                    'TAFTISH_ONE_JUDGES' => $t1 ? [
                        'a' => $t1->ac_judge_a_id,
                        'b' => $t1->ac_judge_b_id,
                        'c' => $t1->ac_judge_c_id,
                    ] : null,
                ]);
            }
        });
    }

    // Раёсат логикаси

    private static function refundBeforePresidency(Proceeding $proc): void
    {
        foreach ([
                     't2',
                     't2_ac_panel',
                     't1_t2_ac_panel',
                     'pres',
                     'pres_ac_panel',
                     'pres_t1_ac_panel',
                     'pres_t2_ac_panel',
                     'pres_fi_t2_ac_panel',
                 ] as $stage) {
            self::refundStage($proc, $stage);
        }
    }

    private static function applyDelta(
        Proceeding $proc,
        string $judgeId,
        string $stage,
        float $delta,
        array $meta = []
    ): void {
        if (!$judgeId || $delta == 0) return;

        ScoreActivity::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'proceeding_id' => $proc->id,
            'judge_id' => $judgeId,
            'stage' => $stage,
            'delta' => $delta,
            'meta' => $meta,
        ]);

        DB::table('judges')
            ->where('id', $judgeId)
            ->update([
                'quality_score' => DB::raw("quality_score + ({$delta})"),
            ]);
    }


    /**
     * Panel sudyalari uchun delta taqsimoti
     * Rais → 100%
     * Qolganlar → 50% / 50%
     */
    private static function applyPanel100_50_50(
        Proceeding $proc,
        string $stage,
        array $judges,
        int $reasonId,
        array $meta = []
    ): void {
        $judges = collect($judges)->filter()->values()->all();

        if (count($judges) !== 3) {
            logger()->error('INVALID PANEL (NOT 3)', compact('stage','judges'));
            return;
        }

        $score = abs((int) \App\Models\Reason::whereKey($reasonId)->value('score'));

        foreach ($judges as $i => $judgeId) {
            $delta = $i === 0 ? -$score : -($score / 2);

            self::applyDelta(
                $proc,
                $judgeId,
                $stage,
                $delta,
                $meta + ['reason_id' => $reasonId]
            );
        }
    }

    public static function savePresidency(Proceeding $proc, array $data): void
    {
        DB::transaction(function () use ($proc, $data) {

            /**
             * 1️⃣ KIMLAR BALL OLISHINI OLDINDAN OLIB QO‘YAMIZ
             */
            $t2Judge = ScoreActivity::where('proceeding_id', $proc->id)
                ->where('stage', 't2')
                ->value('judge_id');

            $t2Panel = ScoreActivity::where('proceeding_id', $proc->id)
                ->where('stage', 't2_ac_panel')
                ->pluck('judge_id')
                ->toArray();

            $t1T2Panel = ScoreActivity::where('proceeding_id', $proc->id)
                ->where('stage', 't1_t2_ac_panel')
                ->pluck('judge_id')
                ->toArray();

            /**
             * 2️⃣ ENDI ESKI BALLARNI TO‘LIQ REFUND
             */
            self::refundBeforePresidency($proc);

            /**
             * 3️⃣ RAYOSAT FACT SAQLASH
             */
            $ac = \App\Models\AppealCassation::where('proceeding_id', $proc->id)->firstOrFail();
            $t2 = \App\Models\TaftishTwo::where('appeal_cassation_id', $ac->id)->first();

            \App\Models\Presidency::updateOrCreate(
                ['appeal_cassation_id' => $ac->id],
                [
                    'proceeding_id' => $proc->id,
                    'taftish_two_id' => $t2?->id,

                    'judge_id' => $data['pres_judge_id'] ?? null,

                    'fi_instance_id' => $data['fi_instance_id'] ?? null,
                    'fi_reason_id'   => $data['fi_reason_id'] ?? null,

                    'ac_instance_id' => $data['pres_ac_instance_id'] ?? null,
                    'ac_reason_id'   => $data['pres_ac_reason_id'] ?? null,

                    't1_instance_id' => $data['t1_instance_id'] ?? null,
                    't1_reason_id'   => $data['t1_reason_id'] ?? null,

                    't2_instance_id' => $data['t2_instance_id'] ?? null,
                    't2_reason_id'   => $data['t2_reason_id'] ?? null,

                    'presidencies_decided_at' => $data['presidencies_decided_at'] ?? null,
                    'file_path' => $data['pres_file_path'] ?? null,
                ]
            );

            /**
             * 4️⃣ SCORE YOZISH
             */

            // 🔴 pres → T2 dagi 1-instansiya sudyasi
            if ($t2Judge && !empty($data['pres_ac_reason_id'])) {
                self::applyDelta(
                    $proc,
                    $t2Judge,
                    'pres',
                    -abs((int)\App\Models\Reason::whereKey($data['pres_ac_reason_id'])->value('score')),
                    ['from' => 'presidency']
                );
            }

            // 🔴 pres_ac_panel → Appeal/Cassation panel
            if (!empty($data['t1_reason_id'])) {
                self::applyPanel100_50_50(
                    $proc,
                    'pres_ac_panel',
                    $t2Panel,
                    $data['t1_reason_id'],
                    ['from' => 'presidency', 'source' => 'ac']
                );
            }

            // 🔴 pres_t2_ac_panel → Taftish-2 panel
            if (!empty($data['t2_reason_id'])) {
                self::applyPanel100_50_50(
                    $proc,
                    'pres_t2_ac_panel',
                    $t1T2Panel,
                    $data['t2_reason_id'],
                    ['from' => 'presidency', 'source' => 't2']
                );
            }

            if ($t2 && !empty($data['fi_reason_id'])) {
                self::applyPanel100_50_50(
                    $proc,
                    'pres_t1_ac_panel',
                    [
                        $t2->t2_judge_a_id,
                        $t2->t2_judge_b_id,
                        $t2->t2_judge_c_id,
                    ],
                    $data['fi_reason_id'],
                    ['from' => 'presidency', 'source' => 'fi']
                );
            }
            logger()->error('🧪 ENTER pres_t1_ac_panel', [
                'has_t2' => (bool) $t2,
                'pres_t1_ac_panel' => $data['pres_t1_ac_panel'] ?? null,
                'judges' => $t2 ? [
                    $t2->t2_judge_a_id,
                    $t2->t2_judge_b_id,
                    $t2->t2_judge_c_id,
                ] : null,
            ]);

        });
    }


}
