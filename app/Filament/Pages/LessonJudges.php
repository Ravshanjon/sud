<?php

namespace App\Filament\Pages;

use App\Models\Judges_Stages;
use App\Models\AcademicQualification;
use Filament\Pages\Page;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Actions\Action;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use PhpParser\Node\Expr\AssignOp\Mod;
use Spatie\Browsershot\Browsershot;

class LessonJudges extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Malaka oshirish';
    protected static string $view = 'filament.pages.lesson-judges';

    public  function getTitle(): string
    {
        return 'Malaka oshirish';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {

                $user = auth()->user();
                $regionId = $user->regions_id;

                $query = Judges_Stages::query()
                    ->where('is_judge_stage', 1)
                    ->with(['judges.establishment.region', 'duration'])
                    ->whereDoesntHave('judges.academicQualification'); // malaka olganlar yashiriladi

                // ROLE = malaka → faqat o‘z regioni
                if ($user->hasRole('malaka') && $regionId) {
                    $query->whereHas('judges.establishment', fn($q) =>
                    $q->where('region_id', $regionId)
                    );
                }

                return $query;
            })

            ->columns([
                TextColumn::make('№')->rowIndex(),

                TextColumn::make('judges.full_name')
                    ->label(__('messages.Судья'))
                    ->searchable(),

                TextColumn::make('judges.establishment.region.name')
                    ->label(__('messages.Вилоят')),

                TextColumn::make('working_place')
                    ->label(__('messages.Иш жойи'))->wrap(),

                // -------------- MUDDATI -----------------
                TextColumn::make('durations_id')
                    ->label(__('messages.Муддати'))
                    ->formatStateUsing(fn($state) => match ((string) $state) {
                        '1' => '5 yil',
                        '2' => '10 yil',
                        '6' => 'Muddatsiz',
                        default => '—',
                    })
                    ->badge(),

                // -------- OXIRGI MALAKA O'QIGAN SANA ----------
                TextColumn::make('last_qualification_date')
                    ->label(__('messages.Охирги малака санаси'))
                    ->state(fn($record) =>
                    $this->getLastQualificationDate($record->judge_id)
                        ? Carbon::parse($this->getLastQualificationDate($record->judge_id))->format("d.m.Y")
                        : "Malaka oshirmagan"
                    )
                    ->badge()
                    ->color(fn($state) =>
                    $state === "Malaka oshirmagan" ? "warning" : "success"
                    ),

                // --------- MALAKA STATUSI (modelda yo‘q!) ----------
                TextColumn::make('training_status')
                    ->label(__('messages.Малака ҳолати'))
                    ->state(fn($record) => $this->trainingStatus($record))
                    ->badge()
                    ->color(fn($state) =>
                    str_contains($state, 'шарт') ? 'danger' : 'success'
                    ),
            ])

            ->filters([
                SelectFilter::make('malaka_filter')
                    ->label(__('messages.Малака ҳолати'))
                    ->options([
                        'needed' => 'Malaka oshirishi shart',
                        'not_yet' => 'Hali muddati kelmagan',
                    ])
                    ->query(function ($query, array $state) {

                        if (empty($state['value'])) return $query;

                        $filter = $state['value'];

                        return $query->where(function ($q) use ($filter) {
                            foreach ($q->get() as $record) {

                                $status = $this->trainingStatus($record);

                                if ($filter === 'needed' && $status === 'Malaka oshirish shart') {
                                    $q->orWhere('id', $record->id);
                                }

                                if ($filter === 'not_yet' && str_contains($status, 'hali')) {
                                    $q->orWhere('id', $record->id);
                                }
                            }
                        });
                    }),

                SelectFilter::make('region_id')
                    ->label(__('messages.Вилоят'))
                    ->relationship('judges.establishment.region', 'name')
                    ->searchable()
                    ->visible(fn () => auth()->user()?->hasRole('super_admin'))
                    ->preload(),
            ])

            ->filtersLayout(\Filament\Tables\Enums\FiltersLayout::AboveContent)

            ->headerActions([
                Action::make('export_pdf')
                    ->label(__('messages.PDF юклаш'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('danger')
                    ->action(function () {

                        $records = $this->getFilteredTableQuery()->get();

                        $html = view('judges.lesson-judges', [
                            'records' => $records,
                        ])->render();

                        $filePath = storage_path('app/lesson-judges.judges');

                        Browsershot::html($html)
                            ->format('A4')
                            ->landscape()
                            ->margins(10, 10, 10, 10)
                            ->noSandbox()
                            ->showBackground()
                            ->save($filePath);

                        return response()->download($filePath)->deleteFileAfterSend(true);
                    }),
            ]);
    }

    // ✔ OXIRGI MALAKA SANASI
    public function getLastQualificationDate($judgeId)
    {
        return AcademicQualification::where('judge_id', $judgeId)
            ->orderByDesc('end_date')
            ->value('end_date');
    }

    // ✔ MALAKA STATUSINI HISOBLASH
    public function trainingStatus(Judges_Stages $stage): string
    {
        $judge = $stage->judges;

        if (!$judge) return 'Ma\'lumot yo\'q';

        // Malaka bo‘lganmi?
        $last = $this->getLastQualificationDate($judge->id);
        if ($last) return "Malika oshirgan";

        // Interval duration bo‘yicha
        $interval = match ($stage->durations_id) {
            1 => 2,     // 5 йил → 2 йилда малак
            2 => 3,     // 10 йил → 3 йилда
            6 => 3,     // Муддатсиз → 3 йилда
            default => 2,
        };

        if (!$stage->start_date) return "Ma'lumot yo\'q";

        $years = Carbon::parse($stage->start_date)->diffInYears(now());

        return $years >= $interval
            ? "Malaka oshirishi shart"
            : "Hali {$interval} yil bo'lmagan";
    }
}
