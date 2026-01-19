<?php

namespace App\Filament\Widgets;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class JudgesTest extends ApexChartWidget
{
    protected static ?string $chartId = 'judgesTest';
    protected static ?int $sort = 15;
    protected static ?string $heading = 'Respublika reytingi';

    protected function getOptions(): array
    {
        /*
        |--------------------------------------------------------------------------
        | 1️⃣ ENG OXIRGI STAGE (HOZIR ISHLAYOTGAN SUDYALAR)
        |--------------------------------------------------------------------------
        */
        $latestStage = DB::table('judges_stages as s')
            ->select('s.judge_id', DB::raw('MAX(s.start_date) as max_start'))
            ->groupBy('s.judge_id');

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ TOP-4 VILOYAT — O‘RTACHA BALL
        |--------------------------------------------------------------------------
        */
        $rows = DB::table('judges as j')
            ->joinSub($latestStage, 'ls', fn ($q) =>
            $q->on('ls.judge_id', '=', 'j.id')
            )
            ->join('judges_stages as js', function ($q) {
                $q->on('js.judge_id', '=', 'j.id')
                    ->on('js.start_date', '=', 'ls.max_start');
            })
            ->rightJoin('regions as r', 'r.id', '=', 'js.region_id')

            ->selectRaw('
            r.name as region,
            ROUND(AVG(j.rating), 2) as avg_score
        ')
            ->groupBy('r.id', 'r.name')
            ->orderByDesc('avg_score')
            ->get();

        if ($rows->isEmpty()) {
            return [
                'chart' => ['type' => 'area', 'height' => 300],
                'series' => [
                    [
                        'name' => 'Ўртача балл',
                        'data' => [0],
                    ],
                ],
                'xaxis' => ['categories' => ['Маълумот йўқ']],
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ DATA
        |--------------------------------------------------------------------------
        */
        $categories = $rows->pluck('region')->toArray();
        $data       = $rows->pluck('avg_score')->map(fn ($v) => (float) $v)->toArray();

        /*
        |--------------------------------------------------------------------------
        | 4️⃣ AREA CHART CONFIG
        |--------------------------------------------------------------------------
        */
        return [
            'chart' => [
                'type' => 'area',
                'height' => 300,
                'toolbar' => ['show' => false],
            ],

            'series' => [
                [
                    'name' => 'Ўртача балл',
                    'data' => $data,
                ],
            ],

            'xaxis' => [
                'categories' => $categories,
                'labels' => [

                    'style' => ['fontFamily' => 'inherit'],
                ],
            ],

            'yaxis' => [
                'labels' => [
                    'style' => ['fontFamily' => 'inherit'],
                ],
            ],

            'stroke' => [
                'curve' => 'smooth',
                'width' => 3,
            ],

            'dataLabels' => [
                'enabled' => false,
            ],

            'fill' => [
                'type' => 'gradient',
                'gradient' => [
                    'shadeIntensity' => 1,
                    'opacityFrom' => 0.4,
                    'opacityTo' => 0.1,
                ],
            ],

            'colors' => ['#333333'],
            'grid' => ['strokeDashArray' => 4],
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        // malaka bo‘lsa ko‘rinmasin
        return !(
            $user &&
            $user->getRoleNames()->contains(
                fn ($r) => Str::lower($r) === 'malaka'
            )
        );
    }
}
