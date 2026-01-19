@dd($judges_stages)
<table style="width: 100%; border: 1px solid #d4d4d4; border-collapse: collapse;" class="text-sm">
    <tbody class="p-2">
    <tr style="height: 35px;">
        <td style="width: 270.641px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="3">
           <span class="flex">
               Sudya kodi:<p>{{$judge->codes}}</p>
           </span>
        </td>
        <td style="width: 412px; height: 35px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><em>{{$currentDate = \Illuminate\Support\Carbon::now()->format('d.m.Y')}} yil holatiga</em></p>
        </td>
        <td class="w-full" style="width: 133px; height: 236px; border: 1px solid #d4d4d4;" rowspan="4">
            <table width="100%">
                <tbody>
                <tr>
                    <td class="text-center">
                        <img src="{{ asset('storage/' . $judge->image) }}" alt="Judge Image" class="">
                    </td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
    <tr style="height: 35px;">
        <td style="width: 682.641px; height: 35px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="5">
            <p style="text-transform: uppercase;">
                <strong>{{$judge->middle_name}} {{$judge->first_name}} {{$judge->last_name}}</strong></p>
        </td>
    </tr>
    <tr style="height: 59px;">
        <td style="width: 682.641px; height: 59px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="5">
{{--            @if($active_position_name)--}}
{{--                <p>{{ $active_position_name }}</p>--}}
{{--            @else--}}
                <p></p>
            @endif

            @if($active_document_type_name)
                <p>Hujjat turi: {{ $active_document_type_name }}</p>
            @endif
        </td>
    </tr>
    <tr style="height: 107px;">
        <td style="width: 270.641px; height: 107px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="3">
            <span class="flex">
                <strong><u>Sudyalik vakolat muddati:</u></strong> 10 yil
            </span>
            <p>18.07.2023 й. - 17.07.2033 й.</p>
            <p><strong><u>Malaka darajasi:</u></strong> 2</p>
        </td>
        <td style="width: 412px; height: 107px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <div class="flex">
                <div>
                    <p><strong class="mr-2"><u>Umumiy yuridik staj:</u></strong></p>
                </div>

                <span>
                    @if($is_judge_stage == 0)
                        @foreach ($judges_stages as $stage)
                            <p>{{ $stage->counter }}</p>
                            <!-- Display all judge stages' counter (e.g. "2 йил, 7 ой, 6 кун") -->
                        @endforeach
                    @elseif($is_judge_stage == 1)
                        <!-- Show only the first judge stage if is_judge_stage is 1 -->
                        @if($judges_stages->isNotEmpty())
                            <p>{{ $judges_stages->first()->counter }}</p>
                            <!-- Display only the first judge stage's counter -->
                        @endif
                    @endif
                </span>
            </div>

            <!-- Loop through all judge stages if is_judge_stage is 0 -->

            @if($judges_stages->isNotEmpty())
                <p><strong><u>Sudyalik staji: </u></strong>
                    @foreach ($judges_stages as $stage)
                        {{ $stage->counter }}
                        <br>
                    @endforeach
                </p>
            @endif
            <div class="flex mt-2">
                <p class="flex justify-between items-center block"><strong>Reying:</strong>
                <div class="text-sm "><span
                        class="font-bold border fi-badge flex items-center justify-center gap-x-1 rounded-md text-xs font-medium ring-1 ring-inset px-2 min-w-[theme(spacing.6)] py-1 fi-color-custom bg-custom-50 text-custom-600 ring-custom-600/10 dark:bg-custom-400/10 dark:text-custom-400 dark:ring-custom-400/30 fi-color-primary">{{$judge->rating}}
                        @if($judge->rating >= 86 && $judge->rating <= 200)
                            NAMUNALI
                        @elseif($judge->rating >= 71 && $judge->rating <= 85)
                            YAXSHI
                        @elseif($judge->rating >= 56 && $judge->rating <= 70)
                            QONIQARLI
                        @elseif($judge->rating <= 55)
                            <span
                                class="bg-custom-600 text-danger-600 bg-gray-300 text-xs font-medium me-2 px-2.5 py-0.5 rounded-sm dark:bg-danger-800 dark:text-pink-300">қониқарсиз</span>
                        @else
                            <span class="badge badge-secondary">N/A</span>
                            <!-- Optional fallback if rating is null or not set -->
                        @endif
                    </span>
                </div>
                </p>
            </div>


        </td>
    </tr>
    <tr style="height: 83px;">
        <td style="width: 185.641px; height: 83px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><strong><u>Tug'ilgan yili:</u></strong></p>
            <p>{{ \Carbon\Carbon::parse($judge->birth_date)->format('d.m.Y') }}</p>
            <p><strong><u>Yoshi:</u></strong> {{$judge->age}}</p>
        </td>
        <td style="height: 83px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><strong><u>Tug'ilgan joyi:</u></strong></p>
            <p>{{$judge->region->name }}</p>
        </td>
        <td style="width: 485px; height: 83px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="3">
            <p><strong><u>Pasport:</u></strong> {{$judge->passport_name}}</p>
            <p><strong><u>PINFL:</u></strong> {{$judge->pinfl }}</p>
            <p><strong><u>Tel.:</u></strong> {{$judge->phone}}</p>
        </td>
    </tr>
    <tr style="height: 131px;">
        <td style="width: 185.641px; height: 131px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><strong><u>Millati:</u></strong></p>
            <p>{{$judge->nationality->name}}</p>
            <p><strong><u>Chet tili: </u></strong></p>
            <p>йўқ</p>
        </td>
        <td style="width: 630px; height: 131px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="4">
            <p><strong><u>Yashash manzili:</u></strong></p>
            <p>{{$judge->address}}</p>

            <p><strong><u>Turmush o'rtogining yashash manzili:</u></strong></p>
            @forelse ($judge->familiesParents7 as $member)
                <p>
                    {{ $member->live_place ?? '—' }}
                </p>
            @empty
                <p>—</p>
            @endforelse
        </td>
    </tr>
    <tr style="height: 131px;">
        <td style="width: 330.641px; height: 238px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="4"
            rowspan="2">
            <p><strong><u>Oilaviy ahvoli:</u></strong></p>
            <p>Oilali, {{ \App\Models\Family::where('judge_id', $judge->id)->whereIn('parents_id', [8, 9])->count() }}
                nafar farzandi bor.</p>
            @php
                $members = \App\Models\Family::with('parents:id,name')
                    ->where('judge_id', $judge->id)
                    ->whereIn('parents_id', [1,2,7])
                    ->orderByRaw('FIELD(parents_id, 1,2,7)')
                    ->orderBy('name')
                    ->get(['id','name','live_place','parents_id','judge_id']);
            @endphp

            @forelse($members as $m)
                <p><strong>{{ $m->parents?->name ?? '—' }}</strong> — {{ $m->name ?? '—' }}
                    — {{ $m->live_place ?? '—' }}</p>
            @empty
            @endforelse
            @php
                $families = collect($judge->families ?? []);
            @endphp

            @forelse ($families as $member)
                @php
                    $parentName = is_iterable($member->parents ?? null)
                        ? (optional($member->parents->first())->name ?? ' ')
                        : ($member->parents?->name ?? ' ');

                    $note = '';
                    if (!empty($member->is_deceased)) {
                        $note = 'vafot etgan';
                    } elseif (!empty($member->working_place)) {
                        $note = $member->working_place;
                    }

                    $birth = !empty($member->birth_date)
                        ? \Carbon\Carbon::parse($member->birth_date)->format('Y') . ' yil.'
                        : '';

                    $region = $member->birth_place ?? '';
                @endphp

                <p>
                    <strong><u>{{ $parentName }}:</u></strong>
                    {{ $member->name ?? '—' }}
                    @if($birth)
                        , {{ $birth }}
                    @endif
                    @if($region)
                        , {{ $region }}
                    @endif
                    @if($note)
                        , {{ $note }}
                    @endif
                </p>
            @empty
                <p>—</p>
            @endforelse
        </td>
        <td style="width: 485px; height: 131px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><strong><u>Xususiy ajrim:</u></strong>
                @php
                    $privateAwardCount = \App\Models\PrivateAward::where('judges_id', $judge->id)->count();
                @endphp

                @if($privateAwardCount > 0)
                    {{ $privateAwardCount }} та
                @endif
            </p>

            <p><strong><u>Xizmat tekshiruvi</u></strong>
                {{ \App\Models\service_inspection::where('judge_id', $judge->id)->count() }} та
            </p>
            <p><strong><u>Tasdig'ini topgan:</u></strong>
                {{ \App\Models\service_inspection::where('judge_id', $judge->id)->where('inspection_cases_id', 1)->count() }}
                ta
            </p>
            <ul>
                <li></li>
            </ul>
            @php
                $confirmedInspections = \App\Models\service_inspection::where('judge_id', $judge->id)
                    ->where('inspection_cases_id', 1) // ✅ "Ha / tasdiqlangan"
                    ->orderBy('date_case')
                    ->get();
            @endphp
            @if($confirmedInspections->isNotEmpty())
                <ul>
                    @foreach($confirmedInspections as $i => $inspection)
                        <li class="text-sm">
                            {{ $i + 1 }}.
                            {{ \Carbon\Carbon::parse($inspection->inspection_date)->format('d.m.Y') }}
                            yilda -
                            {{ $inspection->mistake?->name ?? '—' }}

                        </li>
                    @endforeach
                </ul>
            @endif
        </td>
    </tr>
    <tr style="height: 107px;">
        <td style="width: 485px; height: 107px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><strong><u>Davlat mukofotlari:</u></strong> йўқ</p>
            <p><strong><u>Malumoti:</u></strong></p>
            <p>{{ $judge->university?->name ?? '—' }}</p>

        </td>
    </tr>
    <tr style="height: 83px;">
        <td style="width: 330.641px; height: 83px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="4">
            <p><strong><u>Mehnatga qobilyatsizlik davri:</u></strong></p>
            <p>1. 16.06.2023 й. - 20.06.2023 й. (4 кун)</p>
            <p>2. 17.11.2024 й. - 25.11.2024 й. (8 кун)</p>
        </td>
        <td style="width: 485px; height: 83px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="2">
            <p><strong><u>Malaka oshirganligi:</u></strong></p>
            <p>{{ \App\Models\Judges::whereKey($judge->id)->value('special_education') ?? '—' }}</p>

        </td>
    </tr>
    <tr style="height: 35px;">
        <td style="width: 815.641px; height: 35px; border: 1px solid #d4d4d4; padding-left: 15px;" colspan="6">
            <p><strong>Mehnat faoliyati</strong></p>
        </td>
    </tr>

    @php
        use Carbon\Carbon;

        $stages = $judge->judges_stages
            ->sortBy(function ($stage) {
                // 🔥 h.q. bo‘lsa → 0 (eng birinchi)
                if (is_null($stage->end_date) || Carbon::parse($stage->end_date)->gt(now())) {
                    return 0;
                }

                // ❗ qolganlari → end_date yili bo‘yicha
                return Carbon::parse($stage->end_date)->year;
            });
    @endphp

    @foreach($stages as $stage)
        @php
            $startYear = Carbon::parse($stage->start_date)->year;
            $endDate   = $stage->end_date ? Carbon::parse($stage->end_date) : null;
        @endphp

        <tr>
            <td style="width:175px;height: 40px; border:1px solid #d4d4d4; padding-left:15px;">
                {{ $startYear }}
                —
                @if(!$endDate || $endDate->gt(now()))
                    h.q.
                @else
                    {{ $endDate->year }}
                @endif
                y.
            </td>

            <td style="width:640px; border:1px solid #d4d4d4; padding-left:15px;" colspan="5">
                {{ $stage->working_place }}
            </td>
        </tr>
    @endforeach

    </tbody>
</table>
