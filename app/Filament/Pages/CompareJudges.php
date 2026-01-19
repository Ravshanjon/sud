<?php

namespace App\Filament\Pages;

use App\Models\Judges;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class CompareJudges extends Page
{
    protected static string $view = 'filament.pages.compare-judges';
    protected static ?string $navigationLabel = 'Sudya solishtirish';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';


    public function getTitle(): string|Htmlable
    {
        return 'Sudya solishtirish';
    }

    public array $judges = [];

    protected function getFormSchema(): array
    {
        return [
            Select::make('judges')
                ->label('Sudiyalarni tanlang')
                ->options(
                    Judges::query()
                        ->orderBy('last_name')
                        ->get()
                        ->mapWithKeys(fn($j) => [
                            $j->id => "{$j->last_name} {$j->first_name} {$j->middle_name}",
                        ])
                )
                ->multiple()
                ->searchable()
                ->required()
                ->reactive()
                ->helperText('Kamida 2 ta sudya tanlang'),
        ];
    }

    public function getComparisonChartDataProperty(): array
    {
        $judges = Judges::whereIn('id', $this->judges)->get();

        $labels = [
            'Umumiy reyting',
            'Qarorlar sifati',
            'Masʼuliyat',
            'Chet tili',
            'Qoʻshimcha',
        ];

        $series = $judges->map(function ($j) {
            return [
                'name' => "{$j->last_name} {$j->first_name}",
                'data' => [
                    ($j->rating ?? 0),
                    ($j->quality_score ?? 0),
                    ($j->ethics_score ?? 0),
                    ($j->foreign_language_bonus ?? 0),
                    ($j->adding_rating ?? 0),
                ],
            ];
        })->values()->toArray();

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    protected function getSelectedJudges()
    {
        return Judges::whereIn('id', $this->judges)->get();
    }

    /* 📊 BAR CHART DATA */
    public function getBarChartDataProperty(): array
    {
        $judges = $this->getSelectedJudges();

        return [
            'labels' => $judges->map(fn($j) => "{$j->last_name} {$j->first_name}")->toArray(),
            'series' => [
                [
                    'name' => 'Reyting',
                    'data' => $judges->map(fn($j) => ($j->quality_score ?? 0) +
                        ($j->ethics_score ?? 0) +
                        ($j->foreign_language_bonus ?? 0) +
                        ($j->adding_rating ?? 0)
                    )->toArray(),
                ],
            ],
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin');
    }
}
