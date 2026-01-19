<?php

namespace App\Support;

use App\Models\AppealCassation;
use App\Models\Reason;
use App\Models\TaftishOne;
use App\Models\TaftishTwo;
use App\Models\Proceeding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class ScoreFlow
{
    /** Yagona log helper */
    private static function lg(string $tag, array $ctx = []): void
    {
        Log::info($tag, $ctx);
    }

    private static function trace(): string
    {
        return (string) Str::uuid();
    }

    /**
     * APPEAL / CASSATION — upsert + score (100% refund + 100% apply)
     * $data = ['heard_at','region_id','instance_id','reason_id','judge_a_id','judge_b_id','judge_c_id','rapporteur_judge_id','applied_score']
     */
    public static function applyAC(Proceeding $record, array $data, string $kind = 'appeal'): void
    {
        $payload = $data[$kind] ?? [];
        if (empty($payload)) return;

        DB::transaction(function () use ($record, $payload, $kind) {
            $trace = self::trace();

            $ac = AppealCassation::lockForUpdate()->firstOrNew([
                'proceeding_id' => $record->id,
                'kind'          => $kind,
            ]);

            $judgeId = $record->judge_id;                // 1-instansiya sudyasi
            $old     = (int) ($ac->applied_score ?? 0);
            $new     = (int) ($payload['applied_score'] ?? 0);

            // Upsert AC (eventsiz emas, oddiy save: ACda observer bo'lsa, unda scoring bo'lmasligi lozim)
            if (!$ac->exists) {
                $ac->id            = (string) Str::uuid();
                $ac->proceeding_id = $record->id;
                $ac->kind          = $kind;
            }

            $ac->heard_at            = $payload['heard_at']            ?? null;
            $ac->region_id           = $payload['region_id']           ?? null;
            $ac->instance_id         = $payload['instance_id']         ?? ($payload['instances_id'] ?? null);
            $ac->reason_id           = $payload['reason_id']           ?? null;
            $ac->judge_a_id          = $payload['judge_a_id']          ?? null;
            $ac->judge_b_id          = $payload['judge_b_id']          ?? null;
            $ac->judge_c_id          = $payload['judge_c_id']          ?? null;
            $ac->rapporteur_judge_id = $payload['rapporteur_judge_id'] ?? null;

            $ac->applied_to_judge_id = $judgeId;
            $ac->applied_score       = $new;
            $ac->save();

            self::lg('AC:saved', compact('trace') + [
                    'ac_id'    => $ac->id,
                    'kind'     => $kind,
                    'judge_id' => $judgeId,
                    'old'      => $old,
                    'new'      => $new,
                ]);

            // 100% qaytar + 100% qo‘y (atomar)
            if ($judgeId && $new !== $old) {
                Score::swapPenalty($judgeId, $old, $new, $trace, 'AC');
                self::lg('SCORE:apply (AC)', compact('trace') + [
                        'judge_id' => $judgeId, 'old' => $old, 'new' => $new,
                    ]);
            }
        });
    }

    /**
     * TAFTISH-1 — hozirgi yakuniy AC/T1 ballni 100% qaytarib, T1 ballni 100% qo‘yadi.
     * $t1 = ['decided_at','judge_a_id','judge_b_id','judge_c_id','fi_instance_id','fi_reason_id','ac_instance_id','ac_reason_id','file_path']
     */
    public static function applyT1(Proceeding $record, array $t1): void
    {
        if (empty(array_filter($t1, fn($v) => !is_null($v) && $v !== ''))) return;

        DB::transaction(function () use ($record, $t1) {
            $trace = self::trace();

            $ac = AppealCassation::lockForUpdate()
                ->where('proceeding_id', $record->id)->first();

            if (!$ac) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    't1_ac_instance_id' => 'Апелляция/Кассация киритилмаган — Тафтиш-1ни сақлаб бўлмайди.',
                ]);
            }

            $judgeId = $ac->applied_to_judge_id ?: $record->judge_id;
            $old     = (int) ($ac->applied_score ?? 0);

            // Yangi T1 ball (FI bo‘lsa FI, bo‘lmasa AC tanlanadi)
            $useFi = !empty($t1['fi_reason_id']);
            $new   = (int) (
            $useFi
                ? (Reason::whereKey($t1['fi_reason_id'])->value('score') ?? 0)
                : (Reason::whereKey($t1['ac_reason_id'])->value('score') ?? 0)
            );

            // 100% refund + 100% apply (atomar)
            if ($judgeId && $new !== $old) {
                Score::swapPenalty($judgeId, $old, $new, $trace, 'T1');
                self::lg('SCORE:apply (T1)', compact('trace') + [
                        'judge_id' => $judgeId, 'old' => $old, 'new' => $new,
                    ]);
            }

            // AC ni T1 ga moslab yozamiz (observerni chetlab o'tish shart emas; hisob faqat Score orqali)
            $ac->instance_id = $useFi ? ($t1['fi_instance_id'] ?? $ac->instance_id) : ($t1['ac_instance_id'] ?? $ac->instance_id);
            $ac->reason_id   = $useFi ? ($t1['fi_reason_id']   ?? $ac->reason_id)   : ($t1['ac_reason_id']   ?? $ac->reason_id);
            $ac->applied_score = $new;
            $ac->save();

            // T1 upsert
            $t1row = TaftishOne::firstOrNew(['proceeding_id' => $record->id]);
            if (!$t1row->exists) {
                $t1row->id = (string) Str::uuid();
                $t1row->proceeding_id = $record->id;
            }
            $t1row->appeal_cassation_id = $ac->id;
            $t1row->decided_at     = $t1['decided_at']     ?? null;
            $t1row->judge_a_id     = $t1['judge_a_id']     ?? null;
            $t1row->judge_b_id     = $t1['judge_b_id']     ?? null;
            $t1row->judge_c_id     = $t1['judge_c_id']     ?? null;
            $t1row->fi_instance_id = $t1['fi_instance_id'] ?? null;
            $t1row->fi_reason_id   = $t1['fi_reason_id']   ?? null;
            $t1row->ac_instance_id = $t1['ac_instance_id'] ?? null;
            $t1row->ac_reason_id   = $t1['ac_reason_id']   ?? null;
            $t1row->file_path      = $t1['file_path']      ?? null;
            $t1row->save();

            self::lg('T1:done', compact('trace') + [
                    'judge_id' => $judgeId, 'old' => $old, 'new' => $new,
                    'ac_id' => $ac->id, 't1_id' => $t1row->id, 'used' => $useFi ? 'FI' : 'AC',
                ]);
        });
    }

    /**
     * TAFTISH-2 — hozirgacha (AC/T1) ni to‘liq qaytarib, T2 ni to‘liq qo‘yadi.
     * $t2 = ['decided_at','judge_a_id','judge_b_id','judge_c_id','rapporteur_judge_id','ac_instance_id','ac_reason_id','ac_applied_score','file_path']
     */
    public static function applyT2(Proceeding $record, array $t2): void
    {
        if (empty(array_filter($t2, fn($v) => !is_null($v) && $v !== ''))) return;

        DB::transaction(function () use ($record, $t2) {
            $trace = self::trace();

            $ac = AppealCassation::lockForUpdate()
                ->where('proceeding_id', $record->id)->first();

            if (!$ac) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'ac_reason_id' => 'Апелляция/Кассация киритилмаган — Тафтиш-2ни сақлаб бўлмайди.',
                ]);
            }

            // T2 upsert
            $t2row = TaftishTwo::firstOrNew(['appeal_cassation_id' => $ac->id]);
            if (!$t2row->exists) {
                $t2row->id = (string) Str::uuid();
                $t2row->proceeding_id       = $record->id;
                $t2row->appeal_cassation_id = $ac->id;
                $t1 = TaftishOne::where('appeal_cassation_id', $ac->id)->first();
                $t2row->taftish_one_id = $t1?->id;
            }

            // map fields
            $t2row->decided_at          = $t2['decided_at']          ?? null;
            $t2row->judge_a_id          = $t2['judge_a_id']          ?? null;
            $t2row->judge_b_id          = $t2['judge_b_id']          ?? null;
            $t2row->judge_c_id          = $t2['judge_c_id']          ?? null;
            $t2row->rapporteur_judge_id = $t2['rapporteur_judge_id'] ?? null;
            $t2row->ac_instance_id      = $t2['ac_instance_id']      ?? null;
            $t2row->ac_reason_id        = $t2['ac_reason_id']        ?? null;
            $t2row->file_path           = $t2['file_path']           ?? null;

            $current = (int) ($ac->applied_score ?? 0); // hozirgacha (AC yoki T1) yakuniy jarima
            $new     = (int) (
                $t2['ac_applied_score']
                ?? Reason::whereKey($t2['ac_reason_id'] ?? null)->value('score')
                ?? 0
            );

            $t2row->ac_applied_score = $new;
            $t2row->save();

            // AC ni T2 ga moslab yozamiz
            if (!empty($t2['ac_instance_id'])) $ac->instance_id = $t2['ac_instance_id'];
            if (!empty($t2['ac_reason_id']))   $ac->reason_id   = $t2['ac_reason_id'];
            $ac->applied_score = $new;
            $ac->save();

            $judgeId = $ac->applied_to_judge_id ?: $record->judge_id;

            self::lg('T2:BEGIN', compact('trace') + [
                    'judge_id' => $judgeId, 'current' => $current, 'new' => $new,
                ]);

            if ($judgeId) {
                // 1) AC+T1 to‘liq refund (+current)
                if ($current > 0) {
                    Score::swapPenalty($judgeId, $current, 0, $trace, 'T2:REFUND-AC+T1');
                } else {
                    self::lg('T2:REFUND skip', compact('trace') + ['judge_id' => $judgeId, 'current' => $current]);
                }

                // 2) T2 to‘liq qo‘yish (−new)
                if ($new > 0) {
                    Score::swapPenalty($judgeId, 0, $new, $trace, 'T2:APPLY');
                } else {
                    self::lg('T2:APPLY skip', compact('trace') + ['judge_id' => $judgeId, 'new' => $new]);
                }
            }

            self::lg('T2:END', compact('trace') + [
                    'judge_id' => $judgeId, 'refunded' => $current, 'applied' => $new,
                ]);
        });
    }
}
