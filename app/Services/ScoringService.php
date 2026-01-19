<?php
//
//namespace App\Services;
//
//use App\Models\AppealCassation;
//use App\Models\Proceeding;
//use App\Models\Reason;
//use App\Models\TaftishOne;
//use App\Models\TaftishTwo;
//use App\Support\Score;
//use Illuminate\Support\Facades\DB;
//use Illuminate\Support\Facades\Log;
//use Illuminate\Support\Str;
//
//class ScoringService
//{
//    /**
//     * AC (appeal/cassation) saqlash: avval 100% qaytar, keyin 100% qo'y.
//     */
//    public static function saveAC(Proceeding $record, string $kind, ?string $reasonId): void
//    {
//        DB::transaction(function () use ($record, $kind, $reasonId) {
//            $trace = (string) Str::uuid();
//
//            $ac = AppealCassation::lockForUpdate()->firstOrNew([
//                'proceeding_id' => $record->id,
//                'kind'          => $kind,
//            ]);
//
//            $judgeId = $ac->applied_to_judge_id ?: $record->judge_id;
//            $current = (int) ($ac->applied_score ?? 0);
//
//            $new = (int) (Reason::whereKey($reasonId)->value('score') ?? 0);
//
//            if ($judgeId) {
//                Score::refundThenApply($judgeId, $current, $new, $trace, 'AC');
//            }
//
//            $ac->withoutEvents(function () use ($ac, $reasonId, $new, $judgeId) {
//                if (!$ac->exists) {
//                    $ac->id = (string) Str::uuid();
//                    $ac->applied_to_judge_id = $judgeId;
//                }
//                $ac->reason_id     = $reasonId;
//                $ac->applied_score = $new; // Faqat jarima soni
//                $ac->save();
//            });
//
//            Log::info('AC:SAVED', compact('trace','kind','current','new','judgeId'));
//        });
//    }
//
//    /**
//     * Taftish-1: joriy jarimani 100% qaytarib, T1 jarimasini 100% qo'yadi.
//     * $fiReasonId bo'lsa – o'sha ustuvor; bo'lmasa $acReasonId ishlatiladi.
//     */
//    public static function saveT1(Proceeding $record, ?string $fiReasonId, ?string $acReasonId, array $t1Fields = []): void
//    {
//        DB::transaction(function () use ($record, $fiReasonId, $acReasonId, $t1Fields) {
//            $trace = (string) Str::uuid();
//
//            $ac = AppealCassation::lockForUpdate()
//                ->where('proceeding_id', $record->id)->first();
//
//            if (!$ac) {
//                throw \Illuminate\Validation\ValidationException::withMessages([
//                    't1' => 'Apellyatsiya/Kassatsiya yo‘q — Taftish-1’ni saqlab bo‘lmaydi.',
//                ]);
//            }
//
//            $judgeId = $ac->applied_to_judge_id ?: $record->judge_id;
//            $current = (int) ($ac->applied_score ?? 0);
//
//            $newReasonId = $fiReasonId ?: $acReasonId;
//            $new = (int) (Reason::whereKey($newReasonId)->value('score') ?? 0);
//
//            if ($judgeId) {
//                Score::refundThenApply($judgeId, $current, $new, $trace, 'T1');
//            }
//
//            $ac->withoutEvents(function () use ($ac, $newReasonId, $new) {
//                if ($newReasonId) $ac->reason_id = $newReasonId;
//                $ac->applied_score = $new;
//                $ac->save();
//            });
//
//            $t1 = TaftishOne::firstOrNew(['proceeding_id' => $record->id]);
//            if (!$t1->exists) {
//                $t1->id = (string) Str::uuid();
//                $t1->proceeding_id = $record->id;
//                $t1->appeal_cassation_id = $ac->id;
//            }
//            foreach ($t1Fields as $k => $v) $t1->{$k} = $v;
//            $t1->fi_reason_id = $fiReasonId;
//            $t1->ac_reason_id = $acReasonId;
//            $t1->save();
//
//            Log::info('T1:SAVED', compact('trace','current','new','judgeId'));
//        });
//    }
//
//    /**
//     * Taftish-2: joriy jarimani 100% qaytarib, T2 jarimasini 100% qo'yadi.
//     */
//    public static function saveT2(Proceeding $record, ?string $reasonId, array $t2Fields = []): void
//    {
//        DB::transaction(function () use ($record, $reasonId, $t2Fields) {
//            $trace = (string) Str::uuid();
//
//            $ac = AppealCassation::lockForUpdate()
//                ->where('proceeding_id', $record->id)->first();
//
//            if (!$ac) {
//                throw \Illuminate\Validation\ValidationException::withMessages([
//                    't2' => 'Apellyatsiya/Kassatsiya yo‘q — Taftish-2’ni saqlab bo‘lmaydi.',
//                ]);
//            }
//
//            $judgeId = $ac->applied_to_judge_id ?: $record->judge_id;
//            $current = (int) ($ac->applied_score ?? 0);
//            $new     = (int) (Reason::whereKey($reasonId)->value('score') ?? 0);
//
//            if ($judgeId) {
//                Score::refundThenApply($judgeId, $current, $new, $trace, 'T2');
//            }
//
//            $ac->withoutEvents(function () use ($ac, $reasonId, $new) {
//                if ($reasonId) $ac->reason_id = $reasonId;
//                $ac->applied_score = $new;
//                $ac->save();
//            });
//
//            $t2 = TaftishTwo::firstOrNew(['appeal_cassation_id' => $ac->id]);
//            if (!$t2->exists) {
//                $t2->id = (string) Str::uuid();
//                $t2->proceeding_id       = $record->id;
//                $t2->appeal_cassation_id = $ac->id;
//                $t2->taftish_one_id      = TaftishOne::where('appeal_cassation_id',$ac->id)->value('id');
//            }
//            foreach ($t2Fields as $k => $v) $t2->{$k} = $v;
//            $t2->ac_reason_id     = $reasonId;
//            $t2->ac_applied_score = $new; // ko'rsatish uchun
//            $t2->save();
//
//            Log::info('T2:SAVED', compact('trace','current','new','judgeId'));
//        });
//    }
//
//    /**
//     * Rayosat: xuddi shu naqsh (100% qaytar → 100% qo'y).
//     */
//    public static function savePresidency(Proceeding $record, ?string $reasonId, array $fields = []): void
//    {
//        DB::transaction(function () use ($record, $reasonId, $fields) {
//            $trace = (string) Str::uuid();
//
//            $ac = AppealCassation::lockForUpdate()
//                ->where('proceeding_id', $record->id)->first();
//
//            if (!$ac) {
//                throw \Illuminate\Validation\ValidationException::withMessages([
//                    'pres' => 'Apellyatsiya/Kassatsiya yo‘q — Rayosatni saqlab bo‘lmaydi.',
//                ]);
//            }
//
//            $judgeId = $ac->applied_to_judge_id ?: $record->judge_id;
//            $current = (int) ($ac->applied_score ?? 0);
//            $new     = (int) (Reason::whereKey($reasonId)->value('score') ?? 0);
//
//            if ($judgeId) {
//                Score::refundThenApply($judgeId, $current, $new, $trace, 'PRES');
//            }
//
//            $ac->withoutEvents(function () use ($ac, $reasonId, $new) {
//                if ($reasonId) $ac->reason_id = $reasonId;
//                $ac->applied_score = $new;
//                $ac->save();
//            });
//
//            // agar pres jadvali bo'lsa shu yerda upsert qiling (fields dan)
//            Log::info('PRES:SAVED', compact('trace','current','new','judgeId'));
//        });
//    }
//}
