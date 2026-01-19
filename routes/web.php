<?php

use App\Exports\DesiplineExport;
use App\Filament\Resources\JudgesResource;
use App\Http\Controllers\AppealController;
use App\Http\Controllers\JudgesController;
use App\Http\Controllers\OpenAiController;
use App\Http\Controllers\PDFExportController;
use App\Http\Controllers\StatisticsController;
use App\Services\OCRFamilyService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;


Route::get('/judges/public/{judge}', function (\App\Models\Judges $judge) {
    return view('judges.public', ['judge' => $judge]);

})->name('judges.public');
Route::get('/test-judge', [JudgesController::class, 'testJudgeStage']);

Route::post('/ask', [OpenAIController::class, 'handle']);

Route::get('/judges/{id}/download-judges', [PDFExportController::class, 'downloadPDF'])->name('judges.download-judges');
Route::get('/judges/{id}/profile-judges', [PDFExportController::class, 'profilePdf'])->name('judges.profile-judges');
Route::get('/judge/{id}/cv', [JudgesController::class, 'showCv'])->name('judge.cv');


Route::get('/admin/heatmap/{judge}', function ($judgeId) {
    $data = DB::table('judges_stages')
        ->where('judge_id', $judgeId)
        ->selectRaw('DATE(start_date) as date, COUNT(*) as count')
        ->groupBy('date')
        ->get();
    return $data;
})->name('heatmap.data');


Route::get('/export/desipline', function () {
    return Excel::download(new DesiplineExport, 'desipline.xlsx');
});
Route::get('/statistics/download', [StatisticsController::class, 'download'])->name('statistics.download');

Route::get('/compare-judges/judges/{judgeAId}/{judgeBId}', [PDFExportController::class, 'generate'])
    ->name('compare.judges.judges');

//Route::get('/test-docx', function () {
//    $judgeId = Auth::user()?->judge_id ?? '28207fc9-3181-4814-b766-b7cd6df8a8df';
//
//    $rows = OCRFamilyService::extractFromDocx('docs/family/example.docx', $judgeId);
//
//    return response()->json([
//        'message' => 'Worddan o‘qildi va saqlandi',
//        'lines' => $rows,
//    ]);
//});

//Route::get('/judges/{judge}/analyze-family', [\App\Http\Controllers\FamilyController::class, 'analyze'])
//    ->name('judges.analyze-family');


Route::delete('/judges/appeals/{appeal}/clear-appelation', [\App\Http\Controllers\AppealController::class, 'clearAppelation'])
    ->name('judges.clear-appelation');



Route::get('/judges/{judge}/download', [PDFExportController::class, 'profilePdf'])
    ->name('judges.downloadPDF');





