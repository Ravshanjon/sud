<?php

namespace App\Http\Controllers;

use App\Models\Judges;
use Illuminate\Http\Request;

class CompareJudgesPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $judgeIds = $request->input('judgeIds', []);

        abort_if(count($judgeIds) < 2, 404);

        $judges = Judges::whereIn('id', $judgeIds)->get();

        return view('judges.compare-judges', compact('judges'));
    }
}
