<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JudgeAIAnalyze
{
    /**
     * FIO bo'yicha sudyani topib, dossier (.md) asosida qisqa tahlil qaytaradi.
     * Har doim javob qaytaradi:
     *  - OK: ['ok'=>true, 'judge'=>[], 'text'=>string, 'source'=>'llm'|'fallback', 'stats'=>[]]
     *  - Xato: ['ok'=>false, 'error'=>string, ...]
     */
    public function byFioWithDossier(string $fio, array $llmOptions = []): array
    {
        // ---------- 0) Input ----------
        $fio = preg_replace('/\s+/', ' ', trim($fio));
        if ($fio === '') {
            return ['ok' => false, 'error' => 'FIO kiritilmadi'];
        }
        $tokens = array_values(array_filter(explode(' ', $fio))); // ["Акрамов","Азиз","Асламович"]

        // ---------- 1) Sudyani topish (kirill, kollatsiya, turli tartiblar) ----------
        $collate = 'utf8mb4_unicode_ci';
        $cols = ['id', 'first_name', 'middle_name', 'last_name'];
        if (Schema::hasColumn('judges', 'region_id')) $cols[] = 'region_id';
        if (Schema::hasColumn('judges', 'position_id')) $cols[] = 'position_id';

        $q = DB::table('judges')->select($cols);

        // Full FIO kombinatsiyalar
        $q->where(function ($qq) use ($fio, $collate) {
            $qq->whereRaw("CONCAT_WS(' ', last_name, first_name, middle_name) COLLATE $collate LIKE ?", ["%{$fio}%"])
                ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) COLLATE $collate LIKE ?", ["%{$fio}%"])
                ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) COLLATE $collate LIKE ?", ["%{$fio}%"])
                ->orWhereRaw("CONCAT_WS(' ', last_name, first_name) COLLATE $collate LIKE ?", ["%{$fio}%"]);
        });

        // Tokenlarga ajratib sinash (Ism Familiya [Otasining ismi])
        if (count($tokens) >= 2) {
            $fn = $tokens[0];            // Ism
            $ln = $tokens[1];            // Familiya
            $mn = $tokens[2] ?? null;    // Otasining ismi

            $q->orWhere(function ($qq) use ($ln, $fn, $mn, $collate) {
                $qq->whereRaw("first_name COLLATE $collate LIKE ?", ["%{$fn}%"])
                    ->whereRaw("last_name  COLLATE $collate LIKE ?", ["%{$ln}%"]);
                if ($mn) $qq->whereRaw("middle_name COLLATE $collate LIKE ?", ["%{$mn}%"]);
            });
        }

        $judgeRow = $q->orderBy('last_name')->orderBy('first_name')->first();

        if (!$judgeRow) {
            return ['ok' => false, 'error' => 'Sudya topilmadi (FIO ni boshqa tartibda ham sinab ko‘ring)'];
        }

        $fullName = trim(implode(' ', array_filter([
            $judgeRow->middle_name ?? null,
            $judgeRow->first_name ?? null,
            $judgeRow->last_name ?? null,
        ])));

        $judge = [
            'id' => $judgeRow->id,
            'full_name' => $fullName,
            'region_id' => property_exists($judgeRow, 'region_id') ? ($judgeRow->region_id ?? null) : null,
            'position_id' => property_exists($judgeRow, 'position_id') ? ($judgeRow->position_id ?? null) : null,
        ];

        // ---------- 2) Dossier faylini topish (ID-glob; slug farqi muhim emas) ----------
        $dir = storage_path('app/ai/dossiers');
        $pattern = $dir . DIRECTORY_SEPARATOR . $judge['id'] . '_*.md';
        $matches = glob($pattern);

        $context = '';
        $source  = 'no-dossier';

        if (is_array($matches) && count($matches) > 0) {
            usort($matches, fn ($a, $b) => filemtime($b) <=> filemtime($a));

            $latestFile = $matches[0] ?? null;

            if ($latestFile && file_exists($latestFile)) {
                $context = File::get($latestFile) ?: '';
                $source  = 'dossier';
            }
        }

        if ($context === '') {
            $context = 'Dossier mavjud emas. Tahlil faqat bazadagi statistik maʼlumotlar asosida bajarildi.';
        }


        // ---------- 3) Tez statistikani PHP’da chiqarib, kontekstni ixchamlaymiz ----------
        // (LLM tezligi uchun — uzun .md ni bermaymiz)
        $stats = $this->quickStats($judge['id']);

        $ctxLines = [];
        $ctxLines[] = "Sudya: {$judge['full_name']} (ID={$judge['id']})";
        $ctxLines[] = "Davr: oxirgi 12 oy";
        $ctxLines[] = "Jami hodisalar: " . $stats['total_events'];
        if (!empty($stats['top_categories'])) {
            $ctxLines[] = "Top xatolar:";
            foreach ($stats['top_categories'] as $t) {
                $ctxLines[] = "- {$t['category']} — {$t['share']}%";
            }
        }
        if (!empty($stats['trend'])) {
            $ctxLines[] = "Trend (oylik):";
            foreach ($stats['trend'] as $tr) {
                $ctxLines[] = "- {$tr['month']}: {$tr['events']}";
            }
        }
        if (!empty($stats['examples'])) {
            $ctxLines[] = "Misollar (oxirgi 8):";
            foreach ($stats['examples'] as $ex) {
                $ctxLines[] = "- {$ex['date']} — " . strtoupper($ex['stage']) . ($ex['reason'] ? (" — reason #" . $ex['reason']) : "");
            }
        }

        // Dossierdan ham bitta kichik bo‘lim qo‘shamiz (lekin juda qisqa):
        $snippet = Str::limit($context, 3000, '...'); // ~3KB
        $ctxLines[] = "Dossierdan qisqa parchalar:";
        $ctxLines[] = $snippet;

        // YAKUNIY KONTEXT (8KB limit)
        $finalContext = Str::limit(implode("\n", $ctxLines), 8000, '...');

        // ---------- 4) LLM sozlamalari ----------
        $base = rtrim(config('ai.ollama.base', env('OLLAMA_BASE', 'http://127.0.0.1:11434')), '/');
        $model = config('ai.ollama.model', env('OLLAMA_MODEL', 'llama3.2:latest'));
        // CPU-only barqaror presetlar:
        $defaultOpts = [
            'num_gpu' => 0,
            'num_thread' => (int)env('AI_NUM_THREAD', 32),
            'num_batch' => (int)env('AI_NUM_BATCH', 24),
            'num_ctx' => (int)env('AI_NUM_CTX', 1024),
            'num_predict' => (int)env('AI_NUM_PREDICT', 180),
            'temperature' => (float)env('AI_TEMPERATURE', 0.2),
            'repeat_penalty' => (float)env('AI_REPEAT_PENALTY', 1.1),
        ];
        $options = array_merge($defaultOpts, $llmOptions);

        $system = "Faqat o‘zbek tilida, aniq va qisqa yozing. Uydirma fakt yozmang. Har band 1–2 jumla.";
        $user = <<<TXT
Kontekst:
\"\"\"
{$finalContext}
\"\"\"

Vazifa: Quyidagi formatda qisqa tahlil yozing:
1) Eng ko‘p xatolar (3–5 band, {kategoriya — foiz})
2) Trend (1–2 jumla)
3) O‘rganish kerak bo‘lgan moddalar (3–6 band)
4) Amaliy reja (3–5 band)
5) Qisqa xulosa (1 jumla)
TXT;

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'options' => $options,
            'keep_alive' => env('AI_KEEP_ALIVE', '30m'),
            'stream' => false,
        ];

        // ---------- 5) Kesh + chaqiriq (uzun timeout) ----------
        $timeout = (int)env('AI_HTTP_TIMEOUT', 180);
        $cacheKey = 'ai:judge:' . $judge['id'] . ':' . $model . ':' . md5($finalContext);

        try {
            $text = Cache::remember($cacheKey, now()->addMinutes(20), function () use ($base, $payload, $timeout) {
                $r = Http::timeout($timeout)->retry(1, 200)->post("$base/api/chat", $payload);
                if (!$r->ok()) {
                    throw new \RuntimeException('LLM HTTP ' . $r->status() . ' ' . json_encode($r->json()));
                }
                return $r->json('message.content') ?? '';
            });

            return [
                'ok' => true,
                'source' => 'llm',
                'judge' => $judge,
                'stats' => $stats,
                'text' => $text,
            ];
        } catch (\Throwable $e) {
            // ---------- 6) Fallback: LLM ishlamasa ham foydali xulosa ----------
            $fallback = "LLM vaqtincha javob bermadi. Qisqa rule-based xulosa:\n";
            $fallback .= "- Jami hodisalar: {$stats['total_events']}\n";
            if (!empty($stats['top_categories'])) {
                $tmp = [];
                foreach ($stats['top_categories'] as $t) $tmp[] = "{$t['category']} ({$t['share']}%)";
                $fallback .= "- Eng ko‘p xatolar: " . implode('; ', $tmp) . "\n";
            }
            if (!empty($stats['trend'])) {
                $last = end($stats['trend']);
                $fallback .= "- So‘nggi oy hodisalari: " . (($last['month'] ?? '—')) . " — " . (($last['events'] ?? 0)) . "\n";
            }
            $fallback .= "- Tavsiya: top 3 kategoriyaga e’tibor bering va 3–5 bandlik amaliy reja tuzing.\n";

            return [
                'ok' => true,
                'source' => 'fallback',
                'judge' => $judge,
                'stats' => $stats,
                'text' => $fallback,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Oxirgi 12 oy bo‘yicha tez statistikalar (proceedings/appeal_cassation/taftish_* autodetect).
     * Qaytadi: total_events, top_categories[{category,share}], trend[{month,events}], examples[...]
     */
    private function quickStats(string $judgeId): array
    {
        $from = now()->subMonths(12)->startOfDay();

        $eventTables = array_values(array_filter([
            Schema::hasTable('proceedings') ? 'proceedings' : null,
            Schema::hasTable('appeal_cassation') ? 'appeal_cassation' : null,
            Schema::hasTable('taftish_one') ? 'taftish_one' : null,
            Schema::hasTable('taftish_two') ? 'taftish_two' : null,
            Schema::hasTable('Presidency') ? 'Presidency' : null,
            // Agar sizda boshqacha nomlar bo‘lsa shu yerga qo‘shing:
            Schema::hasTable('appealcassation') ? 'appealcassation' : null,
            Schema::hasTable('proceeding') ? 'proceeding' : null,
        ]));
        dd([
            'judge_id'     => $judgeId,
            'eventTables'  => $eventTables,
        ]);

        // Ko‘p loyihalarda judge FK ustuni nomi turlicha:
        $judgeColsTry = [
            'judge_id', 'judge_a_id', 'judge_b_id', 'judge_c_id',
            'owner_judge_id', 'related_judge_id', 'judges_id', 'created_by_judge_id'
        ];
        $dateColsTry = ['event_date', 'heard_at', 'decided_at', 'created_at', 'updated_at', 'date', 'occurred_at'];

        $sum_total = 0;
        $trend = [];
        $examples = [];
        $cat_count = [];

        foreach ($eventTables as $tbl) {
            // mavjud ustunlardan mosini tanlaymiz
            $jCols = array_values(array_filter($judgeColsTry, fn($c) => Schema::hasColumn($tbl, $c)));
            if (empty($jCols)) continue;

            $dCol = null;
            foreach ($dateColsTry as $c) {
                if (Schema::hasColumn($tbl, $c)) {
                    $dCol = $c;
                    break;
                }
            }
            if (!$dCol) continue;

            // === COUNT (oxirgi 12 oy) — bir nechta judge ustuni bo‘lsa OR bilan qidiramiz
            $qCount = DB::table($tbl)->where(function ($q) use ($jCols, $judgeId) {
                foreach ($jCols as $idx => $col) {
                    $method = $idx === 0 ? 'where' : 'orWhere';
                    $q->{$method}($col, $judgeId);
                }
            })->where($dCol, '>=', $from);

            $cnt = (int)$qCount->count();
            $sum_total += $cnt;

            // === TOP reasons (agar reason_id bo‘lsa)
            if (Schema::hasColumn($tbl, 'reason_id')) {
                $rows = DB::table($tbl)
                    ->select('reason_id', DB::raw('COUNT(*) as c'))
                    ->where(function ($q) use ($jCols, $judgeId) {
                        foreach ($jCols as $idx => $col) {
                            $method = $idx === 0 ? 'where' : 'orWhere';
                            $q->{$method}($col, $judgeId);
                        }
                    })
                    ->where($dCol, '>=', $from)
                    ->groupBy('reason_id')->get();

                foreach ($rows as $r) {
                    $cat_count[$r->reason_id] = ($cat_count[$r->reason_id] ?? 0) + (int)$r->c;
                }
            }

            // === Trend (oylik)
            $rows = DB::table($tbl)
                ->select(DB::raw("DATE_FORMAT($dCol, '%Y-%m') as ym"), DB::raw('COUNT(*) as c'))
                ->where(function ($q) use ($jCols, $judgeId) {
                    foreach ($jCols as $idx => $col) {
                        $method = $idx === 0 ? 'where' : 'orWhere';
                        $q->{$method}($col, $judgeId);
                    }
                })
                ->where($dCol, '>=', $from)
                ->groupBy(DB::raw("DATE_FORMAT($dCol, '%Y-%m')"))
                ->orderBy('ym')->get();

            foreach ($rows as $r) {
                $trend[$r->ym] = ($trend[$r->ym] ?? 0) + (int)$r->c;
            }

            // === Oxirgi 8 ta misol
            $rows = DB::table($tbl)
                ->where(function ($q) use ($jCols, $judgeId) {
                    foreach ($jCols as $idx => $col) {
                        $method = $idx === 0 ? 'where' : 'orWhere';
                        $q->{$method}($col, $judgeId);
                    }
                })
                ->where($dCol, '>=', $from)
                ->orderBy($dCol, 'desc')->limit(8)->get();

            foreach ($rows as $e) {
                $examples[] = [
                    'date' => (string)($e->{$dCol} ?? ''),
                    'stage' => $tbl,
                    'reason' => Schema::hasColumn($tbl, 'reason_id') ? ($e->reason_id ?? null) : null,
                ];
            }
        }

        // Agar 12 oyda hech narsa topilmasa — bir martalik fallback: SANA FILTRISIZ sinab ko‘ramiz
        if ($sum_total === 0) {
            foreach ($eventTables as $tbl) {
                $jCols = array_values(array_filter($judgeColsTry, fn($c) => Schema::hasColumn($tbl, $c)));
                if (empty($jCols)) continue;
                $dCol = null;
                foreach ($dateColsTry as $c) {
                    if (Schema::hasColumn($tbl, $c)) {
                        $dCol = $c;
                        break;
                    }
                }
                if (!$dCol) $dCol = 'created_at'; // oxiri uchun

                $cntAny = DB::table($tbl)->where(function ($q) use ($jCols, $judgeId) {
                    foreach ($jCols as $idx => $col) {
                        $method = $idx === 0 ? 'where' : 'orWhere';
                        $q->{$method}($col, $judgeId);
                    }
                })->count();
                $sum_total += (int)$cntAny;

                if ($cntAny > 0 && empty($examples)) {
                    $rows = DB::table($tbl)
                        ->where(function ($q) use ($jCols, $judgeId) {
                            foreach ($jCols as $idx => $col) {
                                $method = $idx === 0 ? 'where' : 'orWhere';
                                $q->{$method}($col, $judgeId);
                            }
                        })
                        ->orderBy($dCol, 'desc')->limit(8)->get();

                    foreach ($rows as $e) {
                        $examples[] = [
                            'date' => (string)($dCol && isset($e->{$dCol}) ? $e->{$dCol} : ''),
                            'stage' => $tbl,
                            'reason' => Schema::hasColumn($tbl, 'reason_id') ? ($e->reason_id ?? null) : null,
                        ];
                    }
                }
            }
        }

        // reason nomlarini yechish
        $top = [];
        if (!empty($cat_count)) {
            arsort($cat_count);
            $totalForShare = max(1, array_sum($cat_count));
            $i = 0;
            foreach ($cat_count as $rid => $c) {
                $name = $rid ? "reason #$rid" : "—";
                if (Schema::hasTable('reasons')) {
                    $n = DB::table('reasons')->where('id', $rid)->value('name');
                    if ($n) $name = $n;
                }
                $top[] = ['category' => $name, 'share' => round($c * 100 / $totalForShare, 1)];
                if (++$i >= 5) break;
            }
        }

        $trendArr = [];
        foreach ($trend as $ym => $c) $trendArr[] = ['month' => $ym, 'events' => $c];

        return [
            'total_events' => $sum_total,
            'top_categories' => $top,
            'trend' => $trendArr,
            'examples' => array_slice($examples, 0, 8),
        ];
    }

    public function byFio(string $fio, array $llmOptions = []): array
    {
        return $this->ai->byFioWithDossier($fio, $llmOptions);
    }
}
