<?php

namespace App\Providers;

use App\Models\AppealCassation;
use App\Models\BonusJudges;
use App\Models\JudgeActivity;
use App\Models\Presidency;
use App\Models\Proceeding;
use App\Models\ProceedingJudge;
use App\Models\ProceedingScore;
use App\Models\service_inspection;
use App\Models\TaftishOne;
use App\Models\TaftishTwo;
use App\Observers\AppealCassationObserver;
use App\Observers\BonusJudgeObserver;
use App\Observers\JudgeActivityObserver;
use App\Observers\PresidencyObserver;
use App\Observers\ProceedingJudgeObserver;
use App\Observers\ProceedingObserver;
use App\Observers\ProceedingScoreObserver;
use App\Observers\ServiceInspectionObserver;
use App\Observers\TaftishOneObserver;
use App\Observers\TaftishTwoObserver;
use App\Services\JudgeScoreService;

use App\Services\ProceedingScoring;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

use Spatie\Activitylog\Facades\CauserResolver;
use Spatie\Activitylog\Models\Activity as ActivityModel; // <-- MUHIM

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {


//        if (app()->runningInConsole()) return;
//
//        // Filament / web ilova ishga tushganida, har bir so‘rovda yengil supurish
//        // (lock mavjud bo‘lgani uchun serverni qiynamaydi)
//        try {
//            ProceedingScoring::sweepDueAutoRefunds();
//        } catch (\Throwable $e) {
//            Log::error('sweepDueAutoRefunds failed', ['err'=>$e->getMessage()]);
//        }
        // Kim (causer) — auth user
//        CauserResolver::resolveUsing(fn () => auth()->user());
//        DB::listen(function ($query) {
//            Log::channel('stack')->debug('SQL', [
//                'sql'      => $query->sql,
//                'bindings' => $query->bindings,
//                'time_ms'  => $query->time,
//            ]);
//        });

        // Observers
        AppealCassation::observe(AppealCassationObserver::class);
        TaftishOne::observe(TaftishOneObserver::class);
        TaftishTwo::observe(TaftishTwoObserver::class);
        Presidency::observe(PresidencyObserver::class);
        JudgeActivity::observe(JudgeActivityObserver::class);
        service_inspection::observe(ServiceInspectionObserver::class);
        BonusJudges::observe(BonusJudgeObserver::class);

        Schema::defaultStringLength(191);

        // ✅ To‘g‘ri model va type-hint: ActivityModel
//        ActivityModel::saving(function (ActivityModel $activity) {
//            if (app()->runningInConsole() || !request()) return;
//
//            $activity->properties = collect($activity->properties ?? [])
//                ->merge([
//                    'ip'         => request()->ip(),
//                    'user_agent' => substr((string) request()->userAgent(), 0, 255),
//                    'route'      => optional(request()->route())->getName(),
//                    'url'        => request()->fullUrl(),
//                    'method'     => request()->method(),
//                    'payload'    => collect(request()->except(['password','password_confirmation','_token']))
//                        ->map(fn($v) => is_string($v) ? mb_substr($v, 0, 512) : $v)
//                        ->take(40),
//                ])->all();
//        });
    }
}
