<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExJudgesResource\Pages;
use App\Filament\Resources\ExJudgesResource\RelationManagers;
use App\Models\ExJudges;
use App\Models\Judges_Stages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class ExJudgesResource extends Resource
{
    protected static ?string $model = \App\Models\Judges::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Sobiq sudyalar';
    protected static ?string $modelLabel = 'Sobiq sudyalar';
    protected static ?string $pluralModelLabel = 'Sobiq sudyalar';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $regionId = $user->regions_id;

        /*
        |------------------------------------------------------------
        | 1️⃣ OXIRGI JUDGE STAGE (faqat is_judge_stage = 1)
        |------------------------------------------------------------
        */
        $lastJudgeStage = DB::table('judges_stages as s')
            ->select('s.judge_id', DB::raw('MAX(s.start_date) as last_start'))
            ->where('s.is_judge_stage', 1)
            ->groupBy('s.judge_id');

        /*
        |------------------------------------------------------------
        | 2️⃣ EX-JUDGES: end_date <= BUGUN
        |------------------------------------------------------------
        */
        $query = parent::getEloquentQuery()
            ->joinSub($lastJudgeStage, 'ls', function ($q) {
                $q->on('ls.judge_id', '=', 'judges.id');
            })
            ->join('judges_stages as js', function ($q) {
                $q->on('js.judge_id', '=', 'judges.id')
                    ->on('js.start_date', '=', 'ls.last_start');
            })
            ->where('js.is_judge_stage', 1)
            ->whereDate('js.end_date', '<=', now())   // 🔥 MUHIM JOY
            ->leftJoin('establishments', 'judges.establishment_id', '=', 'establishments.id')
            ->select('judges.*', 'establishments.number_state as est_number')
            ->orderByRaw('COALESCE(establishments.number_state, 999999) ASC');

        /*
        |------------------------------------------------------------
        | 3️⃣ MALAKA → FAQAT O‘Z REGIONIDAGI SOBIQLAR
        |------------------------------------------------------------
        */
        if ($user->hasRole('malaka')) {
            return $query->where('establishments.region_id', $regionId);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('establishment.number_state')
                    ->label('№'),
                TextColumn::make('codes')
                    ->label('ID')
                    ->badge()
                    ->searchable(),

                ImageColumn::make('image')
                    ->label(__('messages.Расм'))
                    ->circular()
                    ->alignment('center')
                    ->defaultImageUrl(asset('image/default-avatar.png'))
                    ->disk('public'),

                TextColumn::make('middle_name')->label(__('messages.Фамилияси'))->searchable(),
                TextColumn::make('first_name')->label(__('messages.Исми'))->searchable(),
                TextColumn::make('last_name')->label(__('messages.Отасининг исми'))->searchable(),

                TextColumn::make('faol_ish_joyi')
                    ->wrap(10)
                    ->label(__('messages.Лавозими'))
                    ->getStateUsing(function ($record) {

                        // 1️⃣ Sudya qachon birinchi marta tayinlangan
                        $appointedAt = Judges_Stages::query()
                            ->where('judge_id', $record->id)
                            ->where('is_judge_stage', 1)
                            ->orderBy('start_date')   // ENG BIRINCHI
                            ->value('start_date');

                        if (!$appointedAt) {
                            return '—';
                        }

                        // 2️⃣ Faqat tayinlangandan keyingi OXIRGI lavozim
                        $stage = Judges_Stages::query()
                            ->where('judge_id', $record->id)
                            ->where('is_judge_stage', 1)
                            ->whereDate('start_date', '>=', $appointedAt) // 🔥 MUHIM
                            ->latest('created_at')
                            ->first();

                        return $stage?->working_place ?? '—';
                    }),
            ])
            ->filters([
                //
            ])
            ->actions([
                Action::make('edit_in_judges')
                    ->label('Mehnat faoliyati')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn ($record) =>
                    JudgesResource::getUrl('edit', [
                        'record' => $record,
                    ])
                    )
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }


    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExJudges::route('/'),
            'create' => Pages\CreateExJudges::route('/create'),
            'edit' => Pages\EditExJudges::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
