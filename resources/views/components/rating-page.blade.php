@php
    use App\Models\Proceeding;use App\Models\ScoreActivity;$overall = round($record->rating);
    $grade = match (true) {
        $overall >= 86 => 'Namunali',
        $overall >= 71 => 'Yaxshi',
        $overall >= 56 => 'Qoniqarli',
        default => 'Qoniqarsiz',
    };

  $judgeId = $record->getKey();

    // Apellyatsiya stage'lari
    $appealStages = [
        'ac',
        't1_ac_panel',
        't2_ac_panel',
        'pres_ac_panel',
    ];

    // ScoreActivity + proceeding_id
    $activities = ScoreActivity::query()
        ->where('judge_id', $judgeId)
        ->whereIn('stage', $appealStages)
        ->whereNotNull('proceeding_id')
        ->get();

    /*
     * proceeding_id -> ish toifasi mapping
     * (1 marta olib, keyin cache sifatida ishlatamiz)
     */
    $proceedings = Proceeding::whereIn(
        'id',
        $activities->pluck('proceeding_id')->unique()
    )->get()->keyBy('id');

    /*
     * Ish toifasi + sabab bo‘yicha guruhlash
     */
    $grouped = $activities->groupBy(function ($row) use ($proceedings) {
        $proceeding = $proceedings->get($row->proceeding_id);

        // 🔴 BU YERDA ISH TOIFASI OLINADI
        $caseType = $proceeding->case_type
            ?? $proceeding->category
            ?? 'Иш тоифаси номаълум';

        // Sabab (agar meta bo‘lsa)
        $reason = $row->meta['reason_name']
            ?? $row->meta['decision_name']
            ?? 'O\'zgartirilgan sud qarorlar';

        return $caseType . ' — ' . $reason;
    });

@endphp


<div class="bg-gray-50 border-l p-4 rounded-md">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl text-gray-600 leading-relaxed">
                Sudyaning faoliyati samaradorligini  <br>
                elektron reyting baholash natijasi <br>
                <span class="font-bold">Baholash davri: <span class="font-normal">01.05.2024 - 30.04.2025</span></span>
            </h1>
        </div>
        <div>
            <div class="" style="font-size: 120px;line-height:1; color: #0a84d2">{{ $record->rating }}</div>
            <span class="text-gray-600 text-lg block text-center">{{ $grade}}</span>
        </div>
    </div>

</div>
<x-filament::page>

    <div id="rating-section" class="mb-4 rounded-md " xmlns:x-filament="http://www.w3.org/1999/html">

        <div class="space-y-2">
            <div class="col-span-2 mb-4 ">
                <div class="flex items-start">
                    <div class="" style="height: 150px; width: 170px;">
                        <img
                            src="{{ $record->image ? asset('storage/' . $record->image) : asset('image/default2.jpg') }}"
                            class="w-full h-full max-w-none object-center rounded-full ring-white dark:ring-gray-900  rounded-md">

                    </div>
                    <div class="ml-2">
                        <div class="mb-4 text-2xl" style="font-size: 35px">
                            <div class="flex items-center">
                                <div class="font-bold text-gray-600">
                                    {{ trim("{$record->middle_name} {$record->first_name} {$record->last_name}") ?: 'Nomaʼlum' }}
                                </div>
                                <div class="ml-2">
                                    <a
                                        href="{{ route('filament.admin.resources.judges.view', $record) }}"
                                        class="inline-flex items-center justify-center
               w-9 h-9 rounded-md
               bg-gray-100 hover:bg-gray-200
               text-gray-700 hover:text-gray-900
               transition"
                                        title="Кўриш"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke-width="1.5"
                                             stroke="currentColor"
                                             class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                        </svg>
                                    </a>

                                    <a
                                        href="{{ route('filament.admin.resources.judges.edit', $record) }}"
                                        class="inline-flex items-center justify-center
               w-9 h-9 rounded-md
               bg-gray-100 hover:bg-gray-200
               text-gray-700 hover:text-gray-900
               transition"
                                        title="Таҳрирлаш"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke-width="1.5"
                                             stroke="currentColor"
                                             class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>

                        </div>


                        <div class="text-sm border rounded-md mb-4 p-2">
                            <span class="font-bold">Lavozimi:</span>
                            {{ $record->current_or_future_position_name ?? 'Nomaʼlum' }}
                        </div>

                        <div class="text-sm border rounded-md mb-4 p-2">
                            <span class="font-bold">Tug'ilgan sanasi: </span>
                            {{ $record->birth_date ? \Carbon\Carbon::parse($record->birth_date)->format('d.m.Y') : 'Nomaʼlum' }}
                        </div>

                        <div class="text-sm border rounded-md mb-4 p-2">
                            <span class="font-bold">Sudyalik staji: </span>

                            @php
                                $counters = $record->judges_stages
                                    ->pluck('counter')
                                    ->filter()
                                    ->values();
                            @endphp

                            @if($counters->isNotEmpty())
                                {{ $counters->implode(', ') }}
                            @else
                                Маълумот йўқ
                            @endif
                        </div>

                        {{--                        <div class="text-sm border rounded-md mb-4 p-2">--}}
                        {{--                            <span class="font-bold">Малака даражаси: </span>--}}
                        {{--                            {{ $record->birth_date ? \Carbon\Carbon::parse($record->birth_date)->format('d.m.Y') : 'Nomaʼlum' }}--}}
                        {{--                        </div>--}}

                    </div>
                </div>
                <div class="w-full text-sm text-gray-400">
                    @php
                        $entry = $record->judge_activity_entries;

                        $fields = [
                            'criminal_first_instance_avg' => 'Жиноят иши 1-инстанцияда ўртача иш ҳажми',
                            'criminal_appeal_avg' => 'Жиноят иши апелляцияда ўртача иш ҳажми',
                            'criminal_cassation_avg' => 'Жиноят иши кассацияда ўртача иш ҳажми',
                            'admin_violation_first_instance_avg' => 'Маъмурий ҳуқуқбузарлик 1-инстанцияда ўртача иш ҳажми',
                            'admin_violation_appeal_avg' => 'Маъмурий ҳуқуқбузарлик апелляцияда ўртача иш ҳажми',
                            'admin_violation_cassation_avg' => 'Маъмурий ҳуқуқбузарлик кассацияда ўртача иш ҳажми',
                            'materials_first_instance_avg' => 'Материаллар 1-инстанцияда ўртача иш ҳажми',
                            'materials_appeal_avg' => 'Материаллар апелляцияда ўртача иш ҳажми',
                            'materials_cassation_avg' => 'Материаллар кассацияда ўртача иш ҳажми',
                            'civil_appeal_avg' => 'Фуқаролик иши апелляцияда ўртача иш ҳажми',
                            'civil_cassation_avg' => 'Фуқаролик иши кассацияда ўртача иш ҳажми',
                            'economic_first_instance_avg' => 'Иқтисодий иш 1-инстанцияда ўртача иш ҳажми',
                            'economic_appeal_avg' => 'Иқтисодий иш апелляцияда ўртача иш ҳажми',
                            'economic_cassation_avg' => 'Иқтисодий иш кассацияда ўртача иш ҳажми',
                            'administrative_case_first_instance_avg' => 'Маъмурий иш 1-инстанцияда ўртача иш ҳажми',
                            'administrative_case_appeal_avg' => 'Маъмурий иш апелляцияда ўртача иш ҳажми',
                            'administrative_case_cassation_avg' => 'Маъмурий иш кассацияда ўртача иш ҳажми',
                            'forum_topics_count' => 'Форумдаги мавзулар сони',
                            'forum_comments_count' => 'Форум изоҳлар сони',
                        ];

                        $hasData = collect($fields)->some(fn($label, $key) => ($entry?->$key ?? 0) > 0);
                    @endphp


                    <table class="table-auto w-full rounded-md text-sm text-left border-gray-200">
                        <thead class="bg-gray-100">
                        @if ($hasData)
                            <tr>
                                <th class="px-4 py-2 border">Кўрсаткич</th>
                                <th class="px-4 py-2 border text-center">Қиймат</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($fields as $key => $label)
                            @if (($entry?->$key ?? 0) > 0)
                                <tr>
                                    <td class="px-4 py-2 rounded-xl border-r border-b -ms-2 px-2 text-sm font-medium leading-6 text-gray-950 dark:text-white">{{ $label }}</td>
                                    <td class="px-4 py-2 text-center border-b text-gray-650">
                                                <span style=" color: #0a84d2;">
                                                    {{ $entry->$key }} та
                                                </span>
                                    </td>
                                </tr>
                            @endif
                        @endforeach

                        @endif
                        </tbody>
                    </table>

                </div>
            </div>
            <ul class="p-2">
                <li class="text-sm text-gray-600">Биринчи инстанцияда <span class="font-bold">1405</span> та фуқаролик ишини куриб тамомлаган.</li>
                <li class="text-sm text-gray-600">Биринчи инстанцияда <span class="font-bold">1405</span> та фуқаролик ишини куриб тамомлаган.</li>
                <li class="text-sm text-gray-600">Биринчи инстанцияда <span class="font-bold">1405</span> та фуқаролик ишини куриб тамомлаган.</li>
                <li class="text-sm text-gray-600">Биринчи инстанцияда <span class="font-bold">1405</span> та фуқаролик ишини куриб тамомлаган.</li>
                <li class="text-sm text-gray-600">Биринчи инстанцияда <span class="font-bold">1405</span> та фуқаролик ишини куриб тамомлаган.</li>
            </ul>


            <x-filament::fieldset>
                <div class="flex grid-cols-4 justify-between">
                    <div class="w-full mr-2">

                        <x-filament::fieldset>
                            <x-slot name="label" text="sm">
                                <div class="flex justify-between items-start">
                                    <span>Sud qarorlarining sifati:</span>
                                    <span>

                    <x-filament::badge size="xl">
                        50 / {{ $record->quality_score }}
                    </x-filament::badge>


                </span>
                                </div>

                            </x-slot>

                            @if($grouped->isNotEmpty())
                                <table class="w-full text-sm border border-gray-200 mt-3">
                                    <tbody>

                                    @foreach($grouped as $label => $rows)
                                        <tr class="border-b">
                                            <td class="px-3 py-2">
                                                {{ $label }}
                                            </td>
                                            <td class="px-3 py-2 text-center font-semibold">
                                                {{ $rows->count() }}
                                            </td>
                                            <td class="px-3 py-2 text-center text-red-600 font-semibold">
                                                {{ $rows->sum('delta') }}
                                            </td>
                                        </tr>
                                    @endforeach

                                    <tr class="font-bold border-t">
                                        <td class="px-3 py-2 text-right">Жами</td>
                                        <td class="px-3 py-2 text-center">
                                            {{ $activities->count() }}
                                        </td>
                                        <td class="px-3 py-2 text-center text-red-600">
                                            {{ $activities->sum('delta') }}
                                        </td>
                                    </tr>

                                    </tbody>
                                </table>
                            @endif

                        </x-filament::fieldset>
                    </div>

                    <div class="w-full mr-2">
                        <div class="mb-4">
                            <x-filament::fieldset>
                                <x-slot name="label" text="sm">
                                    <div class="flex justify-between items-center">
                                        <div>Sudyaninig odobi va mas'uliyati:</div>
                                        <div class="flex justify-end">
                                            @php
                                                $ratingSetting = \App\Models\RatingSetting::first();
                                                $ethicsMax = $ratingSetting->ethics_score ?? 45;

                                                $inspections = $record->serviceinspection()->with('prision_type')->get();
                                                $ethicsMistakes = $inspections->filter(fn($i) => $i->prision_type && $i->prision_type->score);
                                                $totalRemoved = $ethicsMistakes->sum(fn($i) => $i->prision_type->score);

                                                $ethicsScore = max(0, $ethicsMax - $totalRemoved);

                                                $totalEthicsWithEtiquette = $ethicsScore + ($record->etiquette_score ?? 0);
                                            @endphp
                                            <x-filament::badge size="xl">
                                                {{ $ethicsMax }} / {{ $ethicsScore }}
                                            </x-filament::badge>
                                        </div>
                                    </div>
                                </x-slot>

                                @php
                                    $inspections = $record->serviceinspection()->with('prision_type')->get();

                                    $ethicsMistakes = $inspections->filter(fn($i) => $i->prision_type && $i->prision_type->score);

                                    $totalRemoved = $ethicsMistakes->sum(fn($i) => $i->prision_type->score);
                                    $totalCount = $ethicsMistakes->count();

                                    $ethicsMax = $ratingSetting->ethics_score ?? 0;
                                @endphp

                                @if ($ethicsMistakes->isNotEmpty())

                                    <div class="flex justify-end mt-4">
                                        <div x-data="{ open: false }" class="relative w-full text-right">
                                            <x-filament::button size="xs" icon="heroicon-o-eye" color="info"
                                                                @click="open = true">
                                                Кўриш
                                            </x-filament::button>

                                            <div
                                                x-show="open"
                                                x-transition
                                                x-cloak
                                                class="fixed inset-0 z-40 bg-gray-950/50 dark:bg-gray-950/75 flex items-center justify-center bg-black bg-opacity-50"
                                                style="backdrop-filter: blur(2px);"
                                            >
                                                Modal ichki kontent
                                                <div
                                                    class="bg-white w-11/12 max-w-12xl rounded-xl shadow-lg p-6 relative">
                                                    <button @click="open = false"
                                                            class="absolute top-4 right-4 text-2xl text-gray-400 hover:text-black">
                                                        &times;
                                                    </button>
                                                    <table class="w-full border text-sm text-left rounded">
                                                        <thead class="bg-gray-100 font-semibold">
                                                        <tr>
                                                            <th class="px-4 py-2 text-center w-8">№</th>
                                                            <th class="px-4 py-2">Сана</th>
                                                            <th class="px-4 py-2">Текширувчи</th>
                                                            <th class="px-4 py-2">Асос</th>
                                                            <th class="px-4 py-2">Жазо</th>
                                                            <th class="px-4 py-2 text-center">Балл</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @foreach ($ethicsMistakes as $index => $mistake)
                                                            <tr class="border-t">
                                                                <td class="px-4 py-2 text-center">{{ $index + 1 }}</td>
                                                                <td class="px-4 py-2">{{ \Carbon\Carbon::parse($mistake->created_at)->format('d.m.Y') }}</td>
                                                                <td class="px-4 py-2">{{ $mistake->inspectionConducted?->name }}</td>
                                                                <td class="px-4 py-2">{{ $mistake->inspectionAdult?->name }}</td>
                                                                <td class="px-4 py-2">{{ $mistake->prision_type?->name }}</td>
                                                                <td class="px-4 py-2 text-center text-red-600">{{ $mistake->score ?? '' }}</td>
                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <table class="w-full text-sm rounded-lg mt-2">
                                        <thead class="text-gray-700 font-semibold">
                                        <tr>
                                            <th class="px-4 py-2 text-left">Жазо тури</th>
                                            <th class="px-4 py-2 text-center">Сони</th>
                                            <th class="px-4 py-2 text-center">Балл</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach ($ethicsMistakes as $mistake)
                                            <tr class="border-t text-left">
                                                <td class="px-4 py-2">
                                                    <x-filament::badge color="danger" size="sm">
                                                        {{ $mistake->prision_type?->name ?? '—' }}
                                                    </x-filament::badge>
                                                </td>
                                                <td class="px-4 py-2 text-center">1</td>
                                                <td class="px-4 py-2 text-center">
                                                    <x-filament::badge color="danger" size="sm">
                                                        -{{ $mistake->prision_type?->score ?? 0 }}
                                                    </x-filament::badge>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                        <tfoot>
                                        <tr class="font-semibold border-t">
                                            <td class="px-4 py-2 text-right">Жами:</td>
                                            <td class="px-4 py-2 text-center">{{ $ethicsMistakes->count() }}</td>
                                            <td class="px-4 py-2 text-center text-red-600">
                                                -{{ $ethicsMistakes->sum(fn($i) => $i->prision_type?->score ?? 0) }}
                                            </td>

                                        </tr>
                                        </tfoot>
                                    </table>
                                @endif

                            </x-filament::fieldset>
                        </div>
                        <x-filament::fieldset>
                            <x-slot name="label" text="sm">
                                <div class="flex justify-between items-center">
                                    <div class="flex flex-wrap gap-2">
                                        @php
                                            $bonuses = $record->bonuses ?? collect();
                                            $totalBonusScore = $bonuses->sum('score');

                                            // Bonuslarni grouping qilish
                                            $groupedBonuses = $bonuses->groupBy('name');
                                        @endphp

                                        <span class="mr-4">Chet tillarini bilishi:</span>
                                        <x-filament::badge color="success" size="lg">
                                            {{ $totalBonusScore }}+
                                        </x-filament::badge>
                                    </div>
                                </div>
                            </x-slot>
                            @if ($bonuses->count() > 0)
                                <table class="table-auto w-full text-sm text-left">
                                    <thead>
                                    <tr class="">
                                        <th class="px-4 py-2 border-b "></th>
                                        <th class="px-4 py-2  border-b text-center">Сони</th>
                                        <th class="px-4 py-2  border-b text-center">Балл</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($groupedBonuses as $name => $group)
                                        @php
                                            $count = $group->count();
                                            $score = $group->sum('score');
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-2  border ">{{ $name }}</td>
                                            <td class="px-4 py-2  border-r border-t text-center">{{$count}}</td>
                                            <td class="px-4 py-2  border-r border-t text-center text-green-600 font-bold">
                                                <x-filament::badge color="success">
                                                    +{{ $score }}
                                                </x-filament::badge>

                                            </td>
                                        </tr>
                                    @endforeach

                                    <!-- Жами -->
                                    <tr class="font-semibold bg-gray-50">
                                        <td class="px-4 py-2 border border-gray-200">Жами</td>
                                        <td class="px-4 py-2 border border-gray-200 text-center">{{ $bonuses->count() }}</td>
                                        <td class="px-4 py-2 border border-gray-200 text-center text-green-600 font-bold"></td>
                                    </tr>
                                    </tbody>
                                </table>
                            @endif

                        </x-filament::fieldset>

                        <div class="mt-4">
                            <x-filament::fieldset>
                                <x-slot name="label" text="sm">
                                    <div class="flex justify-between items-center">
                                        <div class="flex flex-wrap gap-2">
                                            @php
                                                $bonuses = $record->bonuses ?? collect();
                                                $totalBonusScore = $bonuses->sum('score');

                                                // Bonuslarni grouping qilish
                                                $groupedBonuses = $bonuses->groupBy('name');
                                            @endphp

                                            <span class="mr-4">Qo'shimcha bal:</span>
                                        </div>
                                    </div>
                                </x-slot>
                                @if ($record->adding_rating > 0)

                                    <table class="table-auto w-full text-sm text-left border border-gray-200">
                                        <thead class="bg-gray-100">
                                        </thead>
                                        <tbody>
                                        <tr>
                                            <td class="px-4 py-2 border">Иш ҳажми</td>
                                            <td class="px-4 py-2 border text-green-600 font-bold text-center">
                                                +{{ $record->adding_rating }}
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                @endif
                            </x-filament::fieldset>
                        </div>
                    </div>
                </div>
            </x-filament::fieldset>
        </div>
    </div>
</x-filament::page>


@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"
            integrity="sha512-od3A0Ypbf6fKDNpXW+MPbR2RDbMe0C7jz7G8Mja+0nS+nzwr8K6ZUwYgf7xeqxjH3cFZUDjYpNCtvHw9ipLZUg=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById("download-snapshot").addEventListener("click", function () {
                const element = document.getElementById("rating-section");

                const opt = {
                    margin: 0.3,
                    filename: 'sudya-reytingi.judges',
                    image: {type: 'jpeg', quality: 0.98},
                    html2canvas: {scale: 2},
                    jsPDF: {unit: 'in', format: 'a4', orientation: 'landscape'} // 👉 horizontal
                };

                html2pdf().set(opt).from(element).save();
            });
        });
    </script>
@endpush

