<?php

namespace App\Filament\Widgets;

use App\Models\Judges;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class JudgesChart extends ApexChartWidget
{
    protected static ?string $chartId = 'judgesChart';
    protected static ?int $sort = 15;
    protected int|string|array $columnSpan = 'md';

    protected static ?string $heading = 'Viloyatlar bo‘yicha tug‘ilganlik ma’lumoti';

    protected function getOptions(): array
    {
        $rows = DB::table('regions')
            ->leftJoin('judges', 'judges.region_id', '=', 'regions.id')
            ->selectRaw('regions.name as region, COUNT(judges.id) as cnt')
            ->groupBy('regions.id', 'regions.name')
            ->orderByDesc('cnt')
            ->get();

        if ($rows->isEmpty()) {
            return [
                'chart' => ['type' => 'bar', 'height' => 300],
                'series' => [['name' => 'Жами', 'data' => [0]]],
                'xaxis' => ['categories' => ['Маълумот йўқ']],
            ];
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 350,
            ],
            'series' => [
                [
                    'name' => 'Судьялар сони',
                    'data' => $rows->pluck('cnt')->map(fn ($v) => (int) $v)->toArray(),
                ],
            ],
            'xaxis' => [
                'categories' => $rows->pluck('region')->toArray(),
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                        'fontSize' => '12px',
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => ['style' => ['fontFamily' => 'inherit']],
            ],
            'dataLabels' => ['enabled' => false],
            'grid' => ['strokeDashArray' => 4],
            'stroke' => ['show' => true, 'width' => 1],
            'colors' => ['#333333'],
        ];
    }

}
