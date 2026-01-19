@php
    use App\Models\AppealCassation;
    use App\Models\Proceeding;
    use App\Models\TaftishOne;

    $fi = null;  // Birinchi instansiya
    $ac = null;  // Appeal yoki Cassation
    $t1 = null;  // Taftish-1

    // Asosiy yozuvni tahlil qilamiz:
    // $record — Proceeding yoki AppealCassation yoki TaftishOne bo‘lishi mumkin
    if ($record instanceof Proceeding) {
        $fi = $record;
        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
        $t1 = $ac ? TaftishOne::where('appeal_cassation_id', $ac->id)->first() : null;
    } elseif ($record instanceof AppealCassation) {
        $ac = $record;
        $fi = Proceeding::find($record->proceeding_id);
        $t1 = TaftishOne::where('appeal_cassation_id', $record->id)->first();
    } elseif ($record instanceof TaftishOne) {
        $t1 = $record;
        $ac = AppealCassation::find($record->appeal_cassation_id);
        $fi = $ac ? Proceeding::find($ac->proceeding_id) : null;
    }
@endphp
@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $path = $fi->file ?? null;
    $url  = $path
        ? (Str::startsWith($path, ['http://','https://','/']) ? $path : Storage::disk('public')->url($path))
        : null;
@endphp

<div class="space-y-4">

    {{-- 1️⃣ Биринчи инстанция натижаси --}}
    @if($fi)
        <x-filament::fieldset>
            <div class="">
                <x-vertical-timeline/>
                <x-slot name="label">
                    <x-filament::badge color="warning" class="inline-flex items-center gap-2">
                        <span>Биринчи инстанция натижаси</span>

                        @if($url)
                            <a href="{{ $url }}" download rel="noopener"
                               class="inline-flex items-center text-white/90 hover:text-white"
                               title="Юклаб олиш">
                                <x-heroicon-o-arrow-down-tray class="w-4 h-4"/>
                            </a>
                        @else
                            <span class="inline-flex items-center text-white/40" title="Файл йўқ">
            <x-heroicon-o-arrow-down-tray class="w-4 h-4"/>
        </span>
                        @endif
                    </x-filament::badge>
                </x-slot>

            </div>

            <div class="history-tl-container grid grid-cols-3 gap-4 ">
                <ul class="tl">
                    <li class="" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Суд қарори чиқарилган сана</div>
                        <div class="block text-xs text-gray-600"> {{ $fi->issued_at ? \Carbon\Carbon::parse($fi->issued_at)->format('d.m.Y') : '—' }}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">

                        <div class="font-semibold">Иш раками:</div>
                        <div class="block text-xs text-gray-600">{{$fi->manual_number}}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Ишдаги тарафлар</div>
                        <div class="block text-xs text-gray-600">{{$fi->summary}}</div>
                    </li>
                </ul>
                <ul class="tl ">
                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Cуд номи</div>
                        <div class="block text-xs text-gray-600">{{$fi->auto_court_name}}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Иш тоифаси</div>
                        <div class="block text-xs text-gray-600">  {{ $fi?->jobCategory?->name ?? '—' }}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Иш мазмуни</div>
                        <div class="block text-xs text-gray-600">{{$fi->parties}}</div>
                    </li>
                </ul>

                <ul class="tl ">
                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Худуд</div>
                        <div class="block text-xs text-gray-600">{{$fi->auto_region}}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Суд қарори тури</div>
                        <div class="block text-xs text-gray-600">  {{ $fi?->typeOfDecision?->name ?? '—' }}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Лавозим номи</div>
                        <div class="block text-xs text-gray-600">{{$fi->auto_position_category}}</div>
                    </li>
                </ul>
            </div>


        </x-filament::fieldset>
    @endif

    {{-- 2️⃣ Апелляция / Кассация натижаси --}}
    @if($ac)
        @php
            $acKind  = $ac->kind === 'appeal' ? 'Апелляция' : 'Кассация';
            $acDate  = $ac->heard_at ? \Carbon\Carbon::parse($ac->heard_at)->format('d.m.Y') : '—';
            $acRegion = $ac->region->name ?? '—';
            $acInst   = $ac->instance->name ?? '—';
            $acReason = $ac->reason->name ?? '—';
            $acScore  = (int)($ac->applied_score ?? 0);
            $j = fn($id) => $id ? (\App\Models\Judges::find($id)->full_name ?? '—') : '—';
        @endphp

    <div class="flex justify-between">

    </div>
        <x-filament::fieldset>
            <x-slot name="label">
                <x-filament::badge color="info">{{ $acKind }} натижаси</x-filament::badge>
            </x-slot>
                <div class="history-tl-container grid grid-cols-3 gap-4 ">
                    <ul class="tl">
                        <li class="tl-item" ng-repeat="item in retailer_history">
                            <div class="font-semibold">Кўрилган сана</div>
                            <div class="block text-xs text-gray-600"> {{ $acDate }}</div>
                        </li>

                        {{--                    <li class="tl-item" ng-repeat="item in retailer_history">--}}
                        {{--                        <div class="item-title">Марузачи судья:</div>--}}
                        {{--                        <div class="block text-xs text-gray-600">{{ $j($ac->rapporteur_judge_id) }}</div>--}}
                        {{--                    </li>--}}

                        <li class="tl-item" ng-repeat="item in retailer_history">
                            <div class="font-semibold">Марузачи судья</div>
                            <div class="block text-xs text-gray-600">{{ $j($ac->judge_a_id) }}</div>
                        </li>
                    </ul>
                    <ul class="tl ">
                        <li class="tl-item" ng-repeat="item in retailer_history">
                            <div class="font-semibold">Раислик этувчи судьяси</div>
                            <div class="block text-xs text-gray-600">{{ $j($ac->judge_b_id) }}</div>
                        </li>
                        <li class="tl-item" ng-repeat="item in retailer_history">
                            <div class="font-semibold">Ҳайъат судьяси</div>
                            <div class="block text-xs text-gray-600">{{ $j($ac->judge_c_id) }}</div>
                        </li>


                    </ul>
                    <ul class="tl">
                        {{--                    <li class="tl-item" ng-repeat="item in retailer_history">--}}
                        {{--                        <div class="item-title">1-инст. тақдири:</div>--}}
                        {{--                        <div class="block text-xs text-gray-600">{{ $acInst }}</div>--}}
                        {{--                    </li>--}}
                        <li class="tl-item" ng-repeat="item in retailer_history">
                            <div class="font-semibold">1-инстанция тақдири</div>
                            <div class="block text-xs text-gray-600">{{ $acReason }}</div>
                        </li>
                        <li class="tl-item" ng-repeat="item in retailer_history">
                            <div class="font-semibold">1-инстанция сабаби</div>
                            <div class="block text-xs text-gray-600">{{ $acReason }}</div>
                        </li>
{{--                        <li class="tl-item" ng-repeat="item in retailer_history">--}}
{{--                            <div class="font-semibold ">--}}
{{--                                <span class="block text-sm">Олиб ташланган балл</span>--}}
{{--                                <x-filament::badge--}}
{{--                                    color="danger"--}}
{{--                                    size="xs"--}}
{{--                                    class="w-25 !px-2 !py-0.5 !rounded-md !leading-none whitespace-nowrap"--}}
{{--                                >--}}
{{--                                    {{ $acScore }}--}}
{{--                                </x-filament::badge>--}}
{{--                            </div>--}}
{{--                        </li>--}}
                    </ul>
                </div>
        </x-filament::fieldset>
    @endif

    {{-- 3️⃣ Тафтиш-1 натижаси (агар мавжуд бўлса) --}}
    @if($t1)
        <x-filament::fieldset>
            <x-slot name="label">
                <x-filament::badge color="danger">Тафтиш-1 натижаси</x-filament::badge>
            </x-slot>


            <div class="history-tl-container grid grid-cols-3 gap-4 ">
                <ul class="tl">
                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Кўрилган сана</div>
                        <div class="block text-xs text-gray-600">{{ optional($t1->decided_at ? \Carbon\Carbon::parse($t1->decided_at) : null)->format('d.m.Y') ?? '—' }}</div>
                    </li>

                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Марузачи судья</div>
                        <div class="block text-xs text-gray-600">{{ $j($t1->ac_judge_a_id) }}</div>
                    </li>
                </ul>
                <ul class="tl ">
                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Раислик этувчи судьяси</div>
                        <div class="block text-xs text-gray-600">{{ $j($t1->ac_judge_b_id) }}</div>
                    </li>
                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Ҳайъат судьяси</div>
                        <div class="block text-xs text-gray-600">{{ $j($t1->ac_judge_c_id) }}</div>
                    </li>


                </ul>
                <ul class="tl">
                    <li class="tl-item" ng-repeat="item in retailer_history">
                        <div class="font-semibold">Сабаб</div>
                        <div class="block text-xs text-gray-600">{{ $j($t1->fi_reason_id) }}</div>
                    </li>
{{--                    <li class="tl-item" ng-repeat="item in retailer_history">--}}
{{--                        <div class="font-semibold ">--}}
{{--                            <span class="block text-sm">Олиб ташланган балл</span>--}}
{{--                            <x-filament::badge--}}
{{--                                color="danger"--}}
{{--                                size="xs"--}}
{{--                                class="w-25 !px-2 !py-0.5 !rounded-md !leading-none whitespace-nowrap"--}}
{{--                            >--}}

{{--                            </x-filament::badge>--}}
{{--                        </div>--}}
{{--                    </li>--}}
                </ul>
            </div>



{{--            <ul class="tl ">--}}
{{--                <li>--}}
{{--                    <span class="font-semibold">Кўрилган сана:</span>--}}
{{--                    <span class="block text-xs text-gray-600">--}}
{{--                        {{ optional($t1->decided_at ? \Carbon\Carbon::parse($t1->decided_at) : null)->format('d.m.Y') ?? '—' }}--}}
{{--                    </span>--}}
{{--                </li>--}}
{{--                <li class="tl-item" ng-repeat="item in retailer_history">--}}
{{--                    <span class="font-semibold">Маърузачи судья:</span>--}}
{{--                    <span class="block text-xs text-gray-600">--}}
{{--                        {{ \App\Models\Judges::find($t1->ac_judge_a_id)?->full_name ?? '—' }}--}}
{{--                        </span>--}}
{{--                </li>--}}
{{--                <li>--}}
{{--                    <span class="font-semibold">Раислик қилувчи судья:</span>--}}
{{--                    <span class="block text-xs text-gray-600">--}}
{{--                        {{ \App\Models\Judges::find($t1->ac_judge_b_id)?->full_name ?? '—' }}--}}
{{--                    </span>--}}
{{--                </li>--}}
{{--                <li class="tl-item" ng-repeat="item in retailer_history">--}}
{{--                    <span class="font-semibold">Хайат судья:</span>--}}
{{--                    <span class="block text-xs text-gray-600">--}}
{{--                        {{ \App\Models\Judges::find($t1->ac_judge_с_id)?->full_name ?? '—' }}--}}
{{--                        </span>--}}
{{--                </li>--}}
{{--                <li>--}}
{{--                    <span class="font-semibold">Қўлланган балл:</span>--}}
{{--                    <span class="block text-xs text-gray-600">{{ (int)($t1->fi_refund_score ?? 0) }}</span>--}}
{{--                </li>--}}
{{--            </ul>--}}
        </x-filament::fieldset>
    @endif
    {{-- 4️⃣ Тафтиш-2 натижаси --}}
    @php
        use App\Models\TaftishTwo;

        $t2 = null;

        if ($ac) {
            $t2 = TaftishTwo::where('appeal_cassation_id', $ac->id)->first();
        }
    @endphp
    @if($t2)
        @php
            $t2Date   = $t2->decided_at
                ? \Carbon\Carbon::parse($t2->decided_at)->format('d.m.Y')
                : '—';

            $t2FiReason = $t2->fi_reason?->name ?? '—';
            $t2AcReason = $t2->ac_reason?->name ?? '—';

            // helper
            $j = fn($id) => $id
                ? (\App\Models\Judges::find($id)->full_name ?? '—')
                : '—';
        @endphp

        <x-filament::fieldset>
            <x-slot name="label">
                <x-filament::badge color="primary">
                    Тафтиш-2 натижаси
                </x-filament::badge>
            </x-slot>

            <div class="history-tl-container grid grid-cols-3 gap-4">

                {{-- 1️⃣ Асосий маълумот --}}
                <ul class="tl">
                    <li>
                        <div class="font-semibold">Кўрилган сана</div>
                        <div class="block text-xs text-gray-600">
                            {{ $t2Date }}
                        </div>
                    </li>

                    <li>
                        <div class="font-semibold">1-инстанция сабаби</div>
                        <div class="block text-xs text-gray-600">
                            {{ $t2->fiReason?->name ?? '—' }}
                        </div>
                    </li>
                    <li>
                        <div class="font-semibold">Апелляция сабаби</div>
                        <div class="block text-xs text-gray-600">
                            {{ $t2->acReason?->name ?? '—' }}
                        </div>
                    </li>
                    <li>
                        <div class="font-semibold">Тафтиш-1 сабаби</div>
                        <div class="block text-xs text-gray-600">
                            {{ $t2->t1Taf?->name ?? '—' }}
                        </div>
                    </li>
                </ul>

                {{-- 2️⃣ Апелляция / кассация панели --}}
                <ul class="tl">
                    <li>
                        <div class="font-semibold">Маърузачи судья</div>
                        <div class="block text-xs text-gray-600">
                            {{ $j($t2->t2_judge_a_id) }}
                        </div>
                    </li>

                    <li>
                        <div class="font-semibold">Раислик этувчи</div>
                        <div class="block text-xs text-gray-600">
                            {{ $j($t2->t2_judge_b_id) }}
                        </div>
                    </li>

                    <li>
                        <div class="font-semibold">Ҳайъат судьяси</div>
                        <div class="block text-xs text-gray-600">
                            {{ $j($t2->t2_judge_c_id) }}
                        </div>
                    </li>
                </ul>
            </div>
        </x-filament::fieldset>
    @endif

</div>
<style>
    .history-tl-container {
        line-height: 1.5em;
    }

    .history-tl-container ul.tl {
        padding: 0;
        display: inline-block;

    }

    .history-tl-container ul.tl li {
        list-style: none;
        margin: auto;
        margin-left: 0px;
        min-height: 50px;
        /*background: rgba(255,255,0,0.1);*/
        border-left: 1px dashed #86D6FF;
        padding: 0 0 20px 20px;
        position: relative;
    }

    .history-tl-container ul.tl li:last-child {
        border-left: 0;
    }

    .history-tl-container ul.tl li::before {
        position: absolute;
        left: -11px;
        top: 0px;
        content: " ";
        border: 6px solid rgba(255, 255, 255, 0.74);
        border-radius: 500%;
        background: #258CC7;
        height: 20px;
        width: 20px;

    }

    ul.tl li .item-title {
        text-align: left;
        padding-left: 20px;
    }

    ul.tl li .block text-xs text-gray-600 {
        color: rgba(0, 0, 0, 0.5);
        font-size: 12px;
        text-align: left;
        padding-left: 20px;
    }

</style>
