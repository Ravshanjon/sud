<?php

namespace App\Filament\Resources\ExJudgesResource\Pages;

use App\Filament\Resources\ExJudgesResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditExJudges extends EditRecord
{
    protected static string $resource = ExJudgesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
