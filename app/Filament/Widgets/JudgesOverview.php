<?php

namespace App\Filament\Widgets;

use App\Models\Establishment;
use App\Models\Judges;
use App\Models\Judges_Stages;
use App\Models\Regions;
use Filament\Support\RawJs;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class JudgesOverview extends BaseWidget
{
    protected static ?int $sort = 10;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {


        $user = auth()->user();
        $isMalaka = $user && $user->getRoleNames()->contains(fn($r) => Str::lower($r) === 'malaka');
        $scopeRegionId = $isMalaka ? ($user->regions_id ?? null) : (request()->integer('region_id') ?: null);

        $regionId = $isMalaka
            ? ($user->regions_id ?? null)
            : (request()->integer('region_id') ?: null);


        $scopeSuffix = '';
        if ($isMalaka && $regionId) {
            $scopeSuffix = ' (' . \App\Models\Regions::find($regionId)?->name . ')';
        }


// ENG OXIRGI STAGE (hozir ishlayotganlar)
        $latestStage = DB::table('judges_stages as s')
            ->select('s.judge_id', DB::raw('MAX(s.start_date) as max_start'))
            ->groupBy('s.judge_id');

        $workingBase = DB::table('judges as j')
            ->joinSub($latestStage, 'ls', fn($q) => $q->on('ls.judge_id', '=', 'j.id')
            )
            ->join('judges_stages as js', function ($q) {
                $q->on('js.judge_id', '=', 'j.id')
                    ->on('js.start_date', '=', 'ls.max_start');
            })
            ->when($isMalaka && $regionId, fn($q) => $q->where('js.region_id', $regionId)
            );

// JAMI (filterlangan, hozir ishlayotganlar)
        $workingTotal = (clone $workingBase)
            ->distinct('j.id')
            ->count('j.id');

// 🔹 5 YILLIK (durations_id = 1)
        $term5Count = (clone $workingBase)
            ->where('js.durations_id', 1)
            ->distinct('j.id')
            ->count('j.id');

// foiz
        $term5Percent = $workingTotal > 0
            ? round(($term5Count / $workingTotal) * 100, 2)
            : 0;

        // ✅ Legacy nomdan foydalanish uchun:
        $regionId = $scopeRegionId;

        $term10Count = (clone $workingBase)
            ->where('js.durations_id', 2)
            ->distinct('j.id')
            ->count('j.id');

// foiz
        $term10Percent = $workingTotal > 0
            ? round(($term10Count / $workingTotal) * 100, 2)
            : 0;

        $termUnlimitedCount = (clone $workingBase)
            ->where('js.durations_id', 6)
            ->distinct('j.id')
            ->count('j.id');

// foiz
        $termUnlimitedPercent = $workingTotal > 0
            ? round(($termUnlimitedCount / $workingTotal) * 100, 2)
            : 0;

        // === Bazaviy so'rovlar (role ga qarab region scope qo'llanadi) ===
        $judgesQ = Judges::query();
        $establishQ = Establishment::query();
        $stagesQ = Judges_Stages::query();

        if ($isMalaka && $regionId) {
            $judgesQ->where('region_id', $regionId);
            $establishQ->where('region_id', $regionId);
            $stagesQ->where('region_id', $regionId);
        }

        // === Filtrlangan sanashlar (Malaka bo'lsa regionga cheklangan) ===
        $judgesTotalFiltered = (clone $judgesQ)->count();

        $femaleJudgesCount = (clone $judgesQ)
            ->where('judges.gender', 0)
            ->count();

        $femalePercent = $judgesTotalFiltered > 0
            ? round(($femaleJudgesCount / $judgesTotalFiltered) * 100, 2)
            : 0;

        // Vitrina uchun jami sudyalar soni:
        $judgesTotal = $isMalaka ? $judgesTotalFiltered : Judges::count();

        // 65+
        $seniorJudgesCount = $isMalaka
            ? (clone $judgesQ)->where('age', '>=', 65)->count()
            : Judges::where('age', '>=', 65)->count();

        $seniorPercent = $judgesTotal > 0
            ? round(($seniorJudgesCount / $judgesTotal) * 100, 2)
            : 0;

        // Shtatlar / band / bo'sh
        $establishmentCount = (clone $establishQ)->count();
        $usedCount = (clone $stagesQ)->count();
        $vacantCount = max(0, $establishmentCount - $usedCount);
        $vacantPercent = $establishmentCount > 0
            ? round(($vacantCount / $establishmentCount) * 100, 2)
            : 0;

        // === Mismatch: modal mantiqi bilan bir xil (HOZIR ishlayotganlar kesimida) ===
        $latestStage = DB::table('judges_stages as s')
            ->select('s.judge_id', DB::raw('MAX(s.start_date) as max_start'))
            ->groupBy('s.judge_id');

        // Hozir ishlayotganlar bazasi (role-aware)
        $workingBase = DB::table('judges as j')
            ->joinSub($latestStage, 'ls', fn($q) => $q->on('ls.judge_id', '=', 'j.id'))
            ->join('judges_stages as js', function ($q) {
                $q->on('js.judge_id', '=', 'j.id')
                    ->on('js.start_date', '=', 'ls.max_start');
            })
            ->when($isMalaka && $regionId, fn($q) => $q->where('js.region_id', $regionId)); // ⬅️ malaka: faqat hozir shu viloyatda ishlayotganlar

        // Jami hozir shu scope’da ishlayotgan sudyalar
        $workingTotal = (clone $workingBase)->distinct('j.id')->count('j.id');

        // Tug‘ilgan region ≠ hozirgi ish regioni bo‘lganlar (mismatch)
        $mismatchedCount = (clone $workingBase)
            ->whereColumn('j.region_id', '!=', 'js.region_id')
            ->distinct('j.id')
            ->count('j.id');

        // Foiz
        $mismatchPercent = $workingTotal > 0
            ? round(($mismatchedCount / $workingTotal) * 100, 2)
            : 0;

        // UI sarlavhalarida region nomini ko'rsatish (Malaka bo'lsa)
        $scopeSuffix = '';
        if ($isMalaka && $regionId) {
            $regionName = Regions::find($regionId)?->name;
            if ($regionName) $scopeSuffix = ' (' . $regionName . ')';
        }

        $judgesTotalRegion = Establishment::query()
            ->where('region_id', $regionId)   // Samarqand ID
            ->count();
        return [

            Stat::make('Shtat bo\'yicha', $establishmentCount)
                ->description(new HtmlString("
        <div class='space-y-1'>
            <div class='font-semibold text-gray-600'>
                Ishlab turgan: <b class='text-lg text-emerald-600'>{$judgesTotalRegion}</b>
                (" . ($establishmentCount > 0 ? round(($judgesTotalRegion / $establishmentCount) * 100, 1) : 0) . "%)
            </div>
            <div class='font-semibold text-gray-600'>
                Vakant: <b class='text-lg text-red-500'>" . ($establishmentCount - $judgesTotalRegion) . "</b>
                (" . ($establishmentCount > 0 ? round((($establishmentCount - $judgesTotalRegion) / $establishmentCount) * 100, 1) : 0) . "%)
            </div>
        </div>
    "))
                ->color($establishmentCount - $judgesTotalRegion > 0 ? 'warning' : 'success'),

            Stat::make('Ayol sudyalar soni' . $scopeSuffix, $femaleJudgesCount)
                ->description(new HtmlString(
                    "Jami: {$judgesTotalFiltered} ta – " .
                    "<span class='text-2xl'>{$femalePercent}%</span>"
                )),

            Stat::make('Bo\'sh lavozimlar soni' . $scopeSuffix, $vacantCount)
                ->description(new HtmlString(
                    "Jami: {$establishmentCount} ta, Band: {$usedCount} ta – " .
                    "<span class='text-2xl'>{$vacantPercent}%</span> bo'sh'"
                )),

            Stat::make('65 va shu yoshdan oshgan sudyalar' . $scopeSuffix, $seniorJudgesCount)
                ->description(new HtmlString(
                    "Jami: {$judgesTotal} ta sudyaning – " .
                    "<span class='text-2xl'>{$seniorPercent}%</span>"
                ))
                ->extraAttributes([
                    'x-data' => '{}',
                    'x-on:click' => RawJs::make("\$dispatch('open-senior-modal')"),
                    'class' => 'cursor-pointer',
                ]),

            // ✅ Endi mismatch modal bilan 1x1: malaka bo‘lsa faqat o‘z viloyatida HOZIR ishlayotganlar
            Stat::make('Tug\'ilgan va ish joyi turlicha bo\'lgan sudyalar ' . $scopeSuffix, $mismatchedCount)
                ->description(new HtmlString(
                    "Jami: {$workingTotal} ta sudyaning – " .
                    "<span class='text-2xl'>{$mismatchPercent}%</span>"
                ))
                ->extraAttributes([
                    'x-data' => '{}',
                    'x-on:click' => RawJs::make("\$dispatch('open-mismatch-modal')"),
                    'class' => 'cursor-pointer',
                ]),

            Stat::make('5 yillik sudyalar soni' . $scopeSuffix, $term5Count)
                ->description(new HtmlString(
                    "Jami: {$workingTotal} ta – " .
                    "<span class='text-2xl'>{$term5Percent}%</span>"
                )),

            Stat::make('10 yillik sudyalar soni' . $scopeSuffix, $term10Count)
                ->description(new HtmlString(
                    "Jami: {$workingTotal} ta – " .
                    "<span class='text-2xl'>{$term10Percent}%</span>"
                )),

            Stat::make('Муддатсиз судялар' . $scopeSuffix, $termUnlimitedCount)
                ->description(new HtmlString(
                    "Jami: {$workingTotal} ta – " .
                    "<span class='text-2xl'>{$termUnlimitedPercent}%</span>"
                )),

        ];
    }
}
