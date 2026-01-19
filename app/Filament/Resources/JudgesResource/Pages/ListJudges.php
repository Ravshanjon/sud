<?php

namespace App\Filament\Resources\JudgesResource\Pages;

use App\Filament\Exports\JudgesExporter;
use App\Filament\Imports\JudgesImporter;
use App\Filament\Resources\JudgesResource;
use App\Filament\Resources\JudgesResource\Widgets\StatOverview;
use App\Models\Judges;
use App\Models\Judges_Stages;
use App\Models\User;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;


class ListJudges extends ListRecords
{
    protected static string $resource = JudgesResource::class;

    public function mount(): void
    {
        parent::mount();

        $user = auth()->user();
        if (!$user) {
            return;
        }

        /* -------------------------------------------------
         | 1️⃣ Sana + cache
         * ------------------------------------------------- */
        $today = Carbon::today();
        $cacheKey = "birthday_notify_{$user->id}_{$today->toDateString()}";

        if (Cache::has($cacheKey)) {
            return;
        }

        /* -------------------------------------------------
         | 2️⃣ Eng oxirgi sudyalik stage
         * ------------------------------------------------- */
        $latestStage = DB::table('judges_stages as s')
            ->select('s.judge_id', DB::raw('MAX(s.start_date) as max_start'))
            ->where('s.is_judge_stage', 1)
            ->groupBy('s.judge_id');

        /* -------------------------------------------------
         | 3️⃣ Asosiy query
         * ------------------------------------------------- */
        $query = Judges::query()
            ->joinSub($latestStage, 'ls', fn ($q) =>
            $q->on('ls.judge_id', '=', 'judges.id')
            )
            ->join('judges_stages as js', function ($q) {
                $q->on('js.judge_id', '=', 'judges.id')
                    ->on('js.start_date', '=', 'ls.max_start');
            })
            ->join('establishments as e', 'e.id', '=', 'js.establishment_id')
            ->whereMonth('judges.birth_date', $today->month)
            ->whereDay('judges.birth_date', $today->day)
            ->where(function ($q) {
                $q->whereNull('js.end_date')
                    ->orWhere('js.end_date', '>', now());
            });

        /* -------------------------------------------------
         | 4️⃣ Role bo‘yicha filter
         * ------------------------------------------------- */
        if ($user->hasRole('malaka') && $user->regions_id) {
            $query->where('e.region_id', $user->regions_id);
        }

        if ($user->hasRole('judges') && $user->judge_id) {
            $query->where('judges.id', $user->judge_id);
        }

        $judges = $query->get();

        if ($judges->isEmpty()) {
            return;
        }

        /* -------------------------------------------------
         | 5️⃣ Ism + hozirgi lavozim
         * ------------------------------------------------- */
        $items = $judges->map(function ($j) {

            $stage = Judges_Stages::query()
                ->where('judge_id', $j->id)
                ->where('is_judge_stage', 1)
                ->where(function ($q) {
                    $q->whereNull('end_date')
                        ->orWhere('end_date', '>', now());
                })
                ->latest('start_date')
                ->first();

            return [
                'judge_id' => $j->id,
                'html' => "{$j->last_name} {$j->first_name}<br>
                <span class='text-gray-500 text-sm'>
                    {$stage?->working_place}
                </span>",
            ];
        });

        /* -------------------------------------------------
         | 6️⃣ Notify
         * ------------------------------------------------- */
        if ($user->hasRole('malaka')) {
            Notification::make()
                ->title('🎉 Бугун туғилган кун!')
                ->body(
                    "<b>Табриклаймиз!</b><br>
                 Сизга соғлик ва ишингизда омад тилаймиз!<br><br>" .
                    $items->pluck('html')->implode('<br><br>')
                )
                ->success()
                ->persistent()
                ->send();
        }

        if ($user->hasRole('judges')) {
            $item = $items->first();

            Notification::make()
                ->title('🎉 Туғилган кунингиз муборак!')
                ->body(
                    "<b>Ҳурматли судья!</b><br>
                 Сизга соғлик ва адолатли қарорлар тилаймиз!<br><br>" .
                    $item['html']
                )
                ->success()
                ->persistent()
                ->actions([
                    Action::make('cabinet')
                        ->label('Менинг кабинетим')
                        ->url(
                            JudgesResource::getUrl('edit', [
                                'record' => $item['judge_id'],
                            ])
                        ),
                ])
                ->send();
        }

        if (auth()->user()->hasRole('judges')) {
            $judge = \App\Models\Judges::where('pinfl', auth()->user()->pinfl)->first();

            if (!$judge) {
                Notification::make()
                    ->danger()
                    ->title('Маълумот топилмади')
                    ->body('Сизга тегишли маълумот базада мавжуд эмас.')
                    ->send();
                $this->redirect('/');
                return;
            }

            // Faqat oddiy sudya bo‘lsa (masalan, position_category_id == 5) redirect qilinsin
            if ($judge->position_category_id == 5) {
                $this->redirect(JudgesResource::getUrl('view', ['record' => $judge->getKey()]));
            }

            // Sud raisi bo‘lsa (masalan, position_category_id == 1) → hech narsa qilinmaydi
        }

    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }


}
