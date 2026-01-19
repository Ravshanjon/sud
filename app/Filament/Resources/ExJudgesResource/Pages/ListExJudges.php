<?php

namespace App\Filament\Resources\ExJudgesResource\Pages;

use App\Filament\Resources\ExJudgesResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListExJudges extends ListRecords
{
    protected static string $resource = ExJudgesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
