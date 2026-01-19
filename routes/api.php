<?php

use App\Http\Controllers\JudgesController;
use App\Http\Controllers\OpenAIController;
use App\Models\Judges;
use App\Models\User;
use App\Services\JudgeAIAnalyze;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Telegram\Bot\Api;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

//Route::get('/user', function (Request $request) {
//    return $request->user();
//})->middleware('auth:sanctum');

Route::get('/ask', [OpenAIController::class, 'handle']);
Route::post('/ai/analyze-fio', function (\Illuminate\Http\Request $r) {
    return response()->json((new JudgeAIAnalyze)->byFioWithDossier($r->input('fio','')));
});
Route::post('/ai/analyze-fio-lite', function (Request $req) {
    $t0 = microtime(true);
    $stage = 'start';

    try {
        $fio = preg_replace('/\s+/', ' ', trim($req->input('fio', '')));
        if ($fio === '') return response()->json(['error'=>'FIO kiritilmadi','stage'=>$stage], 422);

        // 1) Sudyani topish
        $stage = 'find-judge';
        $cols = ['id','first_name','middle_name','last_name'];
        if (Schema::hasColumn('judges','region_id'))   $cols[]='region_id';
        if (Schema::hasColumn('judges','position_id')) $cols[]='position_id';

        $collate = 'utf8mb4_unicode_ci';
        $tokens = array_values(array_filter(explode(' ', $fio)));

        $q = DB::table('judges')->select($cols);
        $q->where(function($qq) use ($fio,$collate) {
            $qq->whereRaw("CONCAT_WS(' ', last_name, first_name, middle_name) COLLATE $collate LIKE ?", ["%{$fio}%"])
                ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) COLLATE $collate LIKE ?", ["%{$fio}%"])
                ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) COLLATE $collate LIKE ?", ["%{$fio}%"])
                ->orWhereRaw("CONCAT_WS(' ', last_name, first_name) COLLATE $collate LIKE ?", ["%{$fio}%"]);
        });
        if (count($tokens)>=2) {
            $fn=$tokens[0]; $ln=$tokens[1]; $mn=$tokens[2]??null;
            $q->orWhere(function($qq) use ($ln,$fn,$mn,$collate){
                $qq->whereRaw("first_name COLLATE $collate LIKE ?", ["%{$fn}%"])
                    ->whereRaw("last_name  COLLATE $collate LIKE ?", ["%{$ln}%"]);
                if ($mn) $qq->whereRaw("middle_name COLLATE $collate LIKE ?", ["%{$mn}%"]);
            });
        }
        $row = $q->orderBy('last_name')->orderBy('first_name')->first();
        if (!$row) return response()->json(['error'=>'Sudya topilmadi','stage'=>$stage], 404);

        $fullName = trim(implode(' ', array_filter([$row->last_name??null,$row->first_name??null,$row->middle_name??null])));
        $judge = ['id'=>$row->id, 'full_name'=>$fullName];

        // 2) Dossier topish (ID-glob)
        $stage = 'find-dossier';
        $dir = storage_path('app/ai/dossiers');
        $matches = glob($dir . DIRECTORY_SEPARATOR . $judge['id'] . '_*.md') ?: [];
        if (empty($matches)) {
            return response()->json(['error'=>'Dossier topilmadi','stage'=>$stage,'judge'=>$judge], 400);
        }
        // eng so‘nggi yangilanganini tanlaymiz
        usort($matches, fn($a,$b)=>filemtime($b)<=>filemtime($a));
        $path = $matches[0];
        $context = File::get($path) ?: '';

        // 3) Ollama health
        $stage = 'ollama-tags';
        $base = rtrim(config('ai.ollama.base', env('OLLAMA_BASE','http://127.0.0.1:11434')), '/');
        $tags = Http::timeout(5)->get("$base/api/tags");
        if (!$tags->ok()) return response()->json(['error'=>'Ollama/tags xato','stage'=>$stage,'http'=>$tags->status()], 502);

        // 4) LLM chaqirig‘i (CPU-only, 45s timeout)
        $stage = 'ollama-chat';
        $payload = [
            'model' => config('ai.ollama.model', env('OLLAMA_MODEL', 'qwen2.5:7b-instruct')),
            'messages' => [
                ['role'=>'system','content'=>"Faqat o‘zbek tilida javob ber. Uydirma fakt yozmang. Formatni aniq saqla."],
                ['role'=>'user','content'=><<<TXT
Kontekst:
\"\"\"
{$context}
\"\"\"
Vazifa: Quyidagi formatda qisqa tahlil yozing:
1) Eng ko‘p xatolar (3–5 band, {kategoriya — foiz})
2) Trend (1–2 jumla)
3) O‘rganish kerak bo‘lgan moddalar (3–6 band)
4) Amaliy reja (3–5 band)
5) Qisqa xulosa (1 jumla)
TXT],
            ],
            'options' => [
                'num_gpu'=>0,
                'num_thread'=>(int)env('AI_NUM_THREAD',36),
                'num_ctx'=>(int)env('AI_NUM_CTX',1536),
                'num_batch'=>(int)env('AI_NUM_BATCH',16),
                'temperature'=>(float)env('AI_TEMPERATURE',0.2),
                'repeat_penalty'=>(float)env('AI_REPEAT_PENALTY',1.1),
            ],
            'keep_alive'=> env('AI_KEEP_ALIVE','5m'),
            'stream'=>false,
        ];

        $resp = Http::timeout(45)->post("$base/api/chat", $payload);
        if (!$resp->ok()) {
            return response()->json([
                'error'=>'LLM xatosi','stage'=>$stage,'http'=>$resp->status(),'details'=>$resp->json()
            ], 502);
        }

        $text = $resp->json('message.content') ?? '';
        $elapsed = round((microtime(true)-$t0)*1000);

        return response()->json([
            'ok'=>true,
            'stage'=>$stage,
            'ms'=>$elapsed,
            'judge'=>$judge,
            'dossier_path'=>$path,
            'text'=>$text
        ]);
    } catch (\Throwable $e) {
        Log::error('analyze-fio-lite fatal', ['stage'=>$stage, 'e'=>$e]);
        return response()->json(['error'=>'Fatal: '.$e->getMessage(),'stage'=>$stage], 500);
    }
});

Route::get('/judges/{fullName}', function ($fullName) {
    $queryName = mb_strtolower($fullName); // harf farqini oldini olamiz

    $judges = \App\Models\Judges::query()
        ->whereRaw("LOWER(CONCAT(last_name, ' ', first_name, ' ', middle_name)) LIKE ?", ["%$queryName%"])
        ->get();

    if ($judges->isEmpty()) {
        return response()->json(['message' => 'Sudya topilmadi'], 404);
    }

    return response()->json(
        $judges->map(function ($judge) {
            return [
                'photo_url'   => $judge->image
                    ? str_replace(
                        'http://127.0.0.1:8000',
                        'https://2cc3-185-203-238-157.ngrok-free.app',
                        asset('storage/' . $judge->image)
                    )
                    : null,

                'pdf_urls' => $judge->serviceinspection
                    ->filter(fn($inspection) => !empty($inspection->file))
                    ->map(function ($inspection) {
                        return str_replace(
                            'http://127.0.0.1:8000',
                            'https://2cc3-185-203-238-157.ngrok-free.app',
                            asset('storage/' . $inspection->file)
                        );
                    })
                    ->values(),

                'id'   => $judge->id,
                'last_name'   => $judge->last_name,
                'first_name'  => $judge->first_name,
                'middle_name' => $judge->middle_name,
                'age'         => $judge->age,
                'birth_place' => $judge->region?->name ?? 'Nomaʼlum',
                'birth_date'  => \Carbon\Carbon::parse($judge->birth_date)->format('d.m.Y'),
                'position'    => $judge->current_or_future_position_name,
                'rating'      => $judge->overall_score,

            ];
        })
    );
});

//Route::get('judges',JudgesController::class . '@getJudges');
//Route::get('judges',[JudgesController::class, 'index'])->name('judges.index');
Route::get('/test-judges',[JudgesController::class, 'testPdfRead'])->name('testPdfRead');

Route::post('/login', function (Request $request) {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user = \App\Models\User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Login yoki parol noto‘g‘ri'], 401);
    }

    $token = $user->createToken('flutter-login')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $user,
    ]);
});
Route::middleware('auth:sanctum')->get('/judges/self', [JudgesController::class, 'self']);
Route::get('/login', function () {
    return response()->json(['message' => 'Not allowed'], 403);
})->name('login');


