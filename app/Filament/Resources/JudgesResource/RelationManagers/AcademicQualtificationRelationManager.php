<?php

namespace App\Filament\Resources\JudgesResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use FontLib\Table\Type\name;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Style\Tab;

class AcademicQualtificationRelationManager extends RelationManager
{
    protected static string $relationship = 'academicQualification';

    public function getTableHeading(): string
    {
        return ''; // Custom heading
    }


    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('file')
                    ->acceptedFileTypes(['application/judges'])
                    ->maxSize(5120)
                    ->directory('certificates')
                    ->required()
                    ->hint(__('messages.judges файлигина юкланади'))
                    ->multiple(false)
                    ->columnSpanFull()->label(__('messages.Ceртификат'))->required(),
                Forms\Components\DatePicker::make('start_date')
                    ->date('d.m.Y')
                    ->displayFormat('d.m.Y')
                    ->native(false)
                    ->suffixIcon('heroicon-o-calendar')
                    ->label(__('messages.Бошланган санаси'))->columns(1)->required(),
                Forms\Components\DatePicker::make('end_date')
                    ->date('d.m.Y')
                    ->displayFormat('d.m.Y')
                    ->maxDate(now())
                    ->required()
                    ->native(false)
                    ->suffixIcon('heroicon-o-calendar')
                    ->label(__('messages.Тугаган санаси'))->columns(1)
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Malaka')
            ->columns([
                Tables\Columns\TextColumn::make('№')->rowIndex(),
                Tables\Columns\TextColumn::make('file')
                    ->label('Сертификат')
                    ->badge()
                    ->url(fn($record) => Storage::url($record->file))
                    ->openUrlInNewTab()
                    ->formatStateUsing(fn() => 'PDF'),
                Tables\Columns\TextColumn::make('start_date')
                    ->date('d.m.Y')
                    ->label('Бошланган вақти'),
                Tables\Columns\TextColumn::make('end_date')
                    ->date('d.m.Y')
                    ->label('Тугаган вақти')

            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->modalHeading(function ($livewire) {
                        $judge = $livewire->ownerRecord;

                        if (!$judge) {
                            return 'Маълумот топилмади';
                        }

                        $fullName = e($judge->middle_name . ' ' . $judge->first_name . ' ' . $judge->last_name);

                        // Rasmni olish
                        $imageUrl = $judge->image
                            ? asset('storage/' . $judge->image)
                            : asset('image/default-avatar.png');

                        // *** Ish joyi (Judges_Stages dan) ***
                        $activeStage = $judge->judges_stages()
                            ->where('is_judge_stage', 1)
                            ->first();

                        // Agar topilmasa → so‘nggi stage
                        if (!$activeStage) {
                            $activeStage = $judge->stages()
                                ->latest('start_date')
                                ->first();
                        }

                        $workPlace = $activeStage?->position?->name ?? 'Ишлаётган жойи кўрсатилмаган';


                        return new \Illuminate\Support\HtmlString(<<<HTML
        <div class="flex items-center space-x-4 mt-2 mb-2">

            <img src="{$imageUrl}" class="w-16 h-16 rounded-full border object-cover" alt="Sudya rasmi">

            <div class="flex flex-col ml-2">
                <div class="text-lg font-semibold">{$fullName}</div>
                <div class="text-sm text-gray-600 mt-1">{$workPlace}</div>
            </div>

        </div>
    HTML
                        );
                    })
                    ->icon('heroicon-o-plus')
                    ->label(__('messages.Малака оширганлигини қўшиш'))
                    ->icon('heroicon-o-plus-circle')
                    ->size('sm')
                    ->outlined()
                    ->color('primary')
                    ->outlined(),

            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
