<?php

namespace App\Filament\Resources\JudgesResource\RelationManagers;

use App\Models\Qualification;
use App\Models\QualificationName;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class QualificationRelationManager extends RelationManager
{
    protected static string $relationship = 'qualification';

    public function getTableHeading(): string

    {
        return '';
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\Select::make('qualification_name_id')
                    ->label(__('messages.Даража номи'))
                    ->relationship('qualificationNames', 'name')
                    ->required(),
                DatePicker::make('date')
                    ->suffixIcon('heroicon-o-calendar')
                    ->native(false)
                    ->maxDate(now())
                    ->label(__('messages.Даража олган сана'))
                    ->required(),
                DatePicker::make('counter')
                    ->suffixIcon('heroicon-o-calendar')
                    ->native(false)
                    ->maxDate(now())
                    ->label(__('messages.Даража тугайдиган сана'))
                    ->required(),
                FileUpload::make('file')
                    ->label(__('messages.Файл бриктириш'))
                    ->columnSpanFull()
                    ->required()
                    ->nullable(),
            ])
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')->date('Y-m-d')->label(__('__massages.Сана')),
                Tables\Columns\TextColumn::make('name')->label(__('messages.Номи')),
                Tables\Columns\TextColumn::make('file')->label(__('messages.Файл бриктириш')),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->icon('heroicon-o-plus-circle')
                    ->outlined()
                    ->size('sm')
                    ->modalHeading(__('messages.Малака даражаси'))
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    protected static function computeQualificationCounter(?int $qualificationNameId, ?string $date): array
    {
        if (!$qualificationNameId || !$date) {
            return [null, null];
        }

        $name = QualificationName::find($qualificationNameId)?->name;
        if (!$name) {
            return [null, null];
        }

        // d.m.Y bilan kirsa ham tutib olamiz
        try {
            $start = str_contains($date, '.')
                ? Carbon::createFromFormat('d.m.Y', $date)->startOfDay()
                : Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return [null, null];
        }

        // Nomi bo‘yicha yil qo‘shish (xohlasang QualificationName jadvaliga duration_years ustuni qo‘shib bevosita undan o‘qisang ham bo‘ladi)
        $years = match (true) {
            str_contains($name, 'Beshinchi') => 2,
            str_contains($name, 'To\'rtinchi') => 3,
            str_contains($name, 'Uchinchi') => 4,
            str_contains($name, 'Ikkinchi') => 5,
            str_contains($name, 'Birinchi') => null, // belgilanmaydi
            default => null,
        };

        if ($years === null) {
            // Belgilanmagan muddat
            return [null, 'Belgilanmagan'];
        }

        $expires = $start->copy()->addYears($years);
        // counter matni: masalan, "5 йил (гача: 09.10.2030)"
        $counterText = sprintf('%d yil (gacha: %s)', $years, $expires->format('d.m.Y'));

        return [$expires->format('Y-m-d'), $counterText];
    }

}
