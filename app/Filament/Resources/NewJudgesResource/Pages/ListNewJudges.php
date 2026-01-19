<?php

namespace App\Filament\Resources\NewJudgesResource\Pages;

use App\Filament\Resources\NewJudgesResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNewJudges extends ListRecords
{
    protected static string $resource = NewJudgesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
