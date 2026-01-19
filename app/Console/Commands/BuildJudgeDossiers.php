<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;

class BuildJudgeDossiers extends Command
{
    protected $signature = 'ai:dossiers {--months=12} {--limit=0}';
    protected $description = 'Har bir sudya uchun AI dossier (markdown) generatsiya qiladi';

    public function handle(): int
    {
        $months = (int)$this->option('months');
        $limit  = (int)$this->option('limit');

        // ==== 1) Sudyalar ro'yxati ====
        $judgeCols = $this->availableCols('judges', ['id','first_name','middle_name','last_name','region_id','position_id']);
        if (!in_array('id', $judgeCols, true)) {
            $this->error("`judges` jadvalida `id` bo'lishi shart.");
            return self::FAILURE;
        }

        $judgesQ = DB::table('judges')->select($judgeCols)->orderBy('id');
        if ($limit > 0) $judgesQ->limit($limit);
        $judges = $judgesQ->get();

        $outDir = storage_path('app/ai/dossiers');
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }

        $from = Carbon::now()->subMonths(max($months,1))->startOfDay();

        $i = 0;
        foreach ($judges as $j) {
            $fullName = trim(implode(' ', array_filter([
                $j->last_name   ?? null,
                $j->first_name  ?? null,
                $j->middle_name ?? null,
            ])));

            if ($fullName === '') $fullName = (string)$j->id;

            // ==== 2) Statlarni hisoblash (mavjud jadval/ustunlarga mos) ====
            $stats = $this->computeStats((array)$j, $from);

            // ==== 3) Markdown yasash ====
            $md = $this->renderMd($fullName, (array)$j, $stats);
            $slug = Str::slug($fullName);
            $path = $outDir . DIRECTORY_SEPARATOR . "{$j->id}_{$slug}.md";
            File::put($path, $md);

            $i++;
            if ($i % 50 === 0) $this->info("Yozildi: $i ta dossier");
        }

        $this->info("Tayyor: $i ta dossier → $outDir");
        return self::SUCCESS;
    }

    private function availableCols(string $table, array $candidates): array
    {
        $cols = [];
        foreach ($candidates as $c) {
            if (Schema::hasColumn($table, $c)) $cols[] = $c;
        }
        return $cols;
    }

    /**
     * Jadval nomlari turlicha bo‘lishi mumkin. Shuning uchun shartli tekshiruvlar:
     * - proceedings / appeal_cassation / taftish_one/two/three va h.k.
     * - sana ustuni: event_date | heard_at | decided_at | created_at | updated_at — qaysi bor bo‘lsa
     * - reason / reasons.name / reason_id va h.k.
     */
    private function computeStats(array $judge, Carbon $from): array
    {
        $summary = [
            'period'      => "oxirgi {$from->diffInMonths(Carbon::now())} oy",
            'total_events'=> 0,
            'risk_norm'   => 0.0,
        ];
        $topCategories = [];   // ['category'=>'...', 'share'=>float, 'law_refs'=>[], 'examples'=>[]]
        $trend = [];           // ['month'=>'YYYY-MM', 'events'=>N, 'risk_norm'=>float]
        $lastExamples = [];    // oxirgi 10 ta (agar topsa)

        // ---- Qaysi “asosiy” jadval mavjud?
        $eventTables = array_values(array_filter([
            Schema::hasTable('proceedings')       ? 'proceedings'       : null,
            Schema::hasTable('appeal_cassation')  ? 'appeal_cassation'  : null,
            Schema::hasTable('taftish_one')       ? 'taftish_one'       : null,
            Schema::hasTable('taftish_two')       ? 'taftish_two'       : null,
            Schema::hasTable('taftish_three')     ? 'taftish_three'     : null,
        ]));

        $dateCols = ['event_date','heard_at','decided_at','created_at','updated_at'];
        $judgeId  = $judge['id'];

        foreach ($eventTables as $tbl) {
            // Sana ustunini tanlash
            $dateCol = null;
            foreach ($dateCols as $c) { if (Schema::hasColumn($tbl, $c)) { $dateCol = $c; break; } }
            if (!$dateCol) continue;

            // judge_id ustuni bormi?
            $judgeCol = Schema::hasColumn($tbl, 'judge_id') ? 'judge_id' :
                (Schema::hasColumn($tbl, 'judge_a_id') ? 'judge_a_id' : null);
            if (!$judgeCol) continue;

            // Jami hodisalar (oxirgi $from dan)
            $cnt = DB::table($tbl)
                ->where($judgeCol, $judgeId)
                ->where($dateCol, '>=', $from)
                ->count();
            $summary['total_events'] += $cnt;

            // Top categories — reason/reasons
            $reasonCol = Schema::hasColumn($tbl, 'reason_id') ? 'reason_id' : null;
            if ($reasonCol) {
                $rows = DB::table($tbl)
                    ->select($reasonCol.' as reason_id', DB::raw('COUNT(*) as c'))
                    ->where($judgeCol, $judgeId)
                    ->where($dateCol, '>=', $from)
                    ->groupBy($reasonCol)
                    ->orderByDesc('c')
                    ->limit(6)
                    ->get();

                $totalForShare = max(1, array_sum($rows->pluck('c')->all()));
                foreach ($rows as $r) {
                    $name = "reason #{$r->reason_id}";
                    // Agar reasons jadvali bo‘lsa, nomini olib ko‘ramiz
                    if (Schema::hasTable('reasons')) {
                        $name = DB::table('reasons')->where('id',$r->reason_id)->value('name') ?: $name;
                    }
                    $topCategories[] = [
                        'category' => $name,
                        'share'    => round($r->c * 100 / $totalForShare, 1),
                        'law_refs' => $this->lawRefsForReason($r->reason_id),
                        'examples' => [], // quyida to‘ldiramiz
                    ];
                }
            }

            // Trend (oylik)
            $rows = DB::table($tbl)
                ->select(DB::raw("DATE_FORMAT($dateCol, '%Y-%m') as ym"), DB::raw('COUNT(*) as c'))
                ->where($judgeCol, $judgeId)
                ->where($dateCol, '>=', $from)
                ->groupBy(DB::raw("DATE_FORMAT($dateCol, '%Y-%m')"))
                ->orderBy('ym')
                ->get();

            foreach ($rows as $r) {
                $trend[] = ['month' => $r->ym, 'events' => (int)$r->c, 'risk_norm' => 0.0];
            }

            // Oxirgi 10 dalil
            $ex = DB::table($tbl)
                ->where($judgeCol, $judgeId)
                ->where($dateCol, '>=', $from)
                ->orderBy($dateCol, 'desc')
                ->limit(10)
                ->get();
            foreach ($ex as $e) {
                $lastExamples[] = [
                    'event_date' => (string)($e->{$dateCol} ?? ''),
                    'stage'      => $tbl,
                    'reason_id'  => property_exists($e,'reason_id') ? $e->reason_id : null,
                ];
            }
        }

        // Eng ko‘p kategoriyalar bo‘yicha 2-3 ta misol qo‘shamiz (mavjud bo‘lsa)
        if (!empty($topCategories) && !empty($lastExamples)) {
            foreach ($topCategories as &$tc) {
                $needed = 2;
                foreach ($lastExamples as $e) {
                    if ($needed <= 0) break;
                    if ($tc['category'] === "reason #{$e['reason_id']}") {
                        $tc['examples'][] = [
                            'event_date' => $e['event_date'],
                            'stage'      => $e['stage'],
                            'reason'     => $tc['category'],
                        ];
                        $needed--;
                    }
                }
            }
        }

        return [
            'summary'       => $summary,
            'top_categories'=> $topCategories,
            'trend'         => $trend,
            'last_examples' => array_slice($lastExamples, 0, 10),
        ];
    }

    private function lawRefsForReason($reasonId): array
    {
        if (!$reasonId || !Schema::hasTable('reasons')) return [];
        $law = DB::table('reasons')->where('id',$reasonId)->value('score'); // sizda 'name','score' bor degan edingiz
        return $law ? ["score: {$law}"] : [];
    }

    private function renderMd(string $fullName, array $judgeRow, array $stats): string
    {
        $lines = [];
        $lines[] = "# Sudya Dossier: {$fullName}";
        $lines[] = "";
        $lines[] = "- Region ID: " . ($judgeRow['region_id'] ?? '—');
        $lines[] = "- Position ID: " . ($judgeRow['position_id'] ?? '—');
        $lines[] = "- Davr: {$stats['summary']['period']}";
        $lines[] = "- Jami hodisalar: {$stats['summary']['total_events']}";
        $lines[] = "- Risk (norm): {$stats['summary']['risk_norm']}";
        $lines[] = "";

        $lines[] = "## Eng ko‘p xatolar (Top)";
        if (!empty($stats['top_categories'])) {
            foreach ($stats['top_categories'] as $t) {
                $lines[] = "- **{$t['category']}** — {$t['share']}%";
                if (!empty($t['examples'])) {
                    foreach ($t['examples'] as $ex) {
                        $lines[] = "  - {$ex['event_date']} — " . strtoupper($ex['stage']) . " — {$ex['reason']}";
                    }
                }
                if (!empty($t['law_refs'])) {
                    $lines[] = "  - Qonun/moddalar: " . implode(', ', $t['law_refs']);
                }
            }
        } else {
            $lines[] = "- (Topilmadi — skeleton)";
        }

        $lines[] = "";
        $lines[] = "## Trend (oylik)";
        if (!empty($stats['trend'])) {
            foreach ($stats['trend'] as $tr) {
                $lines[] = "- {$tr['month']} — hodisa: {$tr['events']} (risk_norm: {$tr['risk_norm']})";
            }
        } else {
            $lines[] = "- (Topilmadi — skeleton)";
        }

        $lines[] = "";
        $lines[] = "## Oxirgi 10 dalil";
        if (!empty($stats['last_examples'])) {
            foreach ($stats['last_examples'] as $e) {
                $lines[] = "- {$e['event_date']} — " . strtoupper($e['stage']) . " — reason #{$e['reason_id']}";
            }
        } else {
            $lines[] = "- (Topilmadi — skeleton)";
        }

        return implode("\n", $lines) . "\n";
    }
}
