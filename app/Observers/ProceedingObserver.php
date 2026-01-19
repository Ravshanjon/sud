<?php

namespace App\Observers;

use App\Models\Proceeding;
use App\Services\ProceedingScoring;

class ProceedingObserver
{
    public function created(Proceeding $proceeding): void
    {
        ProceedingScoring::recalculate($proceeding);
    }

    public function updated(Proceeding $proceeding): void
    {
        ProceedingScoring::recalculate($proceeding);
    }

    public function deleted(Proceeding $proceeding): void
    {
        // delete bo‘lganda ham ballarni qaytarish kerak
        ProceedingScoring::recalculate($proceeding);
    }

    public function restored(Proceeding $proceeding): void
    {
        ProceedingScoring::recalculate($proceeding);
    }
}
