<div class="flex items-center justify-end mb-3">
    <a
        href="{{ route('filament.admin.resources.judges.edit', $record) }}"
        class="inline-flex items-center justify-center
               w-9 h-9
               hover:bg-custom-50
               rounded-md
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
    <a
        href="{{ route('judges.downloadPDF', $record->id) }}"
        class="ml-2 inline-flex items-center justify-center
            hover:bg-custom-50
               w-9 h-9
               rounded-md
               bg-gray-100 hover:bg-gray-200
               text-gray-700 hover:text-gray-900
               transition"
        title="Юклаб олиш"
    >
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
             class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/>
        </svg>

    </a>
</div>

<ul class="space-y-2 text-sm">

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Millati:
        </div>
        <div class="flex-1 break-words">
            {{ $record->nationality?->name ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Tug'ilgan sanasi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->birth_date
                ? \Carbon\Carbon::parse($record->birth_date)->format('d.m.Y')
                : '—'
            }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Tug'ilgan joyi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->region?->name ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Doimiy ro'yhatda turish manzili:
        </div>
        <div class="flex-1 break-words">
            {{ $record->permanent_address ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Yashash manzili:
        </div>
        <div class="flex-1 break-words">
            {{ $record->address ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Ma'lumoti:
        </div>
        <div class="flex-1 break-words">
            {{ $record->legal_experience ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Tamomlagan oliygohi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->university?->name ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Mutahhasisligi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->specialty ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Malaka darajasi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->qualification_level ?? '—' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Ilmiy darajasi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->scientific_degree ? 'бор' : 'йўқ' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Jinsi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->gender == 1 ? 'Erkak' : 'Ayol' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Ilmiy unvoni:
        </div>
        <div class="flex-1 break-words">
            {{ $record->academic_title ? 'Bor' : 'Yo\'q' }}
        </div>
    </li>

    <li class="p-2 rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Davlat tomonidan berilgan mukofotlari:
        </div>
        <div class="flex-1 break-words">
            {{ $record->leadership_experience ? 'бор' : 'йўқ' }}
        </div>
    </li>

    <li class="p-2  rounded-md bg-gray-50 flex gap-4 items-start">
        <div class="text-gray-950 border-r pr-3 max-w-xs w-full font-medium text-gray-600 break-words">
            Partiyaviyligi:
        </div>
        <div class="flex-1 break-words">
            {{ $record->party_affiliation ? 'Bor' : 'Yo\'q' }}
        </div>
    </li>

</ul>

