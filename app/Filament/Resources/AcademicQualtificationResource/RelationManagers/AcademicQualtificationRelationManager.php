<?php

namespace App\Filament\Resources\AcademicQualtificationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use GuzzleHttp\Psr7\UploadedFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AcademicQualtificationRelationManager extends RelationManager
{
    protected static string $relationship = 'AcademicQualtification';

    public function getTableHeading(): string
    {
        return ''; // Custom heading
    }


    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('file'),
                Forms\Components\TextInput::make('start_date'),
                Forms\Components\TextInput::make('end_date')
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Malaka')
            ->columns([
                Tables\Columns\TextColumn::make('Malaka'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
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
