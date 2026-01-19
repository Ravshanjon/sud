@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Str;

    $user = auth()->user();
    $isMalaka = $user && $user->getRoleNames()->contains(fn ($r) => Str::lower($r) === 'malaka');
    $userRegionId = $user?->regions_id;

    $rows = \App\Models\Judges::query()
        ->from('judges as j')
        ->joinSub(
            DB::table('judges_stages as s')
                ->select('s.judge_id', DB::raw('MAX(s.start_date) as max_start'))
                ->groupBy('s.judge_id'),
            'ls',
            fn ($q) => $q->on('ls.judge_id', '=', 'j.id')
        )
        ->join('judges_stages as js', function ($q) {
            $q->on('js.judge_id', '=', 'j.id')
              ->on('js.start_date', '=', 'ls.max_start');
        })
        ->when($isMalaka && $userRegionId, fn ($q) => $q->where('js.region_id', $userRegionId))
        ->join('regions as rj', 'rj.id', '=', 'j.region_id')
        ->join('regions as rs', 'rs.id', '=', 'js.region_id')
        ->leftJoin('positions as pos', 'pos.id', '=', 'js.position_id')
        ->whereColumn('j.region_id', '!=', 'js.region_id')
        ->select([
            'j.id',
            DB::raw("TRIM(CONCAT_WS(' ', j.last_name, j.first_name, j.middle_name)) as full_name"),
            'j.image',
            'rj.name as birth_region',
            'rs.name as work_region',
            'pos.name as position_name',
        ])
        ->orderBy('full_name')
        ->limit(200)
        ->get();
@endphp

<div
    x-data="{
        open: false,
        search: '',
        birthRegion: '',
        workRegion: '',
        position: ''
    }"
    x-on:open-mismatch-modal.window="open = true"
>
    <!-- Backdrop -->
    <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-40 bg-black/30 backdrop-blur"
        @click="open = false"
    ></div>

    <!-- Modal -->
    <div
        x-show="open"
        x-transition
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
        <div class="w-full max-w-5xl bg-white dark:bg-gray-900 rounded-xl shadow-xl">

            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b dark:border-gray-800">
                <h2 class="text-lg font-bold">
                    Туғилган ва иш жойи турлича бўлган судьялар
                </h2>
                <button @click="open = false" class="text-xl text-gray-400 hover:text-gray-600">✕</button>
            </div>

            <!-- Filters -->
            <div class="flex p-4 bg-gray-50 dark:bg-gray-800">
                <input
                    type="text"
                    placeholder="Ф.И.Ш бўйича қидириш"
                    x-model="search"
                    class="rounded-md text-sm dark:bg-gray-900"
                >

                <select x-model="birthRegion" class="rounded-md text-sm dark:bg-gray-900">
                    <option value="">Туғилган вилояти</option>
                    @foreach($rows->pluck('birth_region')->unique()->sort() as $r)
                        <option value="{{ $r }}">{{ $r }}</option>
                    @endforeach
                </select>

                <select x-model="workRegion" class="rounded-md text-sm dark:bg-gray-900">
                    <option value="">Иш жойи вилояти</option>
                    @foreach($rows->pluck('work_region')->unique()->sort() as $r)
                        <option value="{{ $r }}">{{ $r }}</option>
                    @endforeach
                </select>

                <select x-model="position" class="rounded-md text-sm dark:bg-gray-900">
                    <option value="">Лавозими</option>
                    @foreach($rows->pluck('position_name')->unique()->sort() as $p)
                        <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Table -->
            <div class="p-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100 dark:bg-gray-700">
                    <tr>
                        <th class="p-2">№</th>
                        <th class="p-2">Ф.И.Ш</th>
                        <th class="p-2">Туғилган вилояти</th>
                        <th class="p-2">Иш жойи вилояти</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $i => $j)
                        <tr
                            x-show="
        (!search || $el.dataset.name.includes(search.toLowerCase())) &&
        (!birthRegion || birthRegion === $el.dataset.birth) &&
        (!workRegion || workRegion === $el.dataset.work) &&
        (!position || position === $el.dataset.position)
    "
                            data-name="{{ Str::lower($j->full_name) }}"
                            data-birth="{{ $j->birth_region }}"
                            data-work="{{ $j->work_region }}"
                            data-position="{{ $j->position_name }}"
                            class="border-b dark:border-gray-800"
                        >
                            <td class="p-2">{{ $i + 1 }}</td>
                            <td class="p-2 text-blue-600">
                                <a href="{{ route('filament.admin.resources.judges.view', $j->id) }}">
                                    {{ $j->full_name }}
                                </a>
                                <div class="text-xs text-gray-500">
                                    {{ $j->position_name ?? '—' }}
                                </div>
                            </td>
                            <td class="p-2">{{ $j->birth_region }}</td>
                            <td class="p-2">{{ $j->work_region }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 text-right border-t dark:border-gray-800">
                <x-filament::button color="gray" @click="open = false">
                    Ёпиш
                </x-filament::button>
            </div>
        </div>
    </div>
</div>
