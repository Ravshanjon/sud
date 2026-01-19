<div class="mt-6 p-4 bg-gray-50 border rounded-xl">
    <h3 class="font-semibold text-blue-700">✅ Footer view ishladi!</h3>
    <ul class="list-disc list-inside text-gray-700 text-sm mt-2">
        @if($hasAppeal)
            <li>Апелляцияда иштирок этган</li>
        @endif
        @if($hasCassation)
            <li>Кассацияда иштирок этган</li>
        @endif
        @if($hasTaftishOne)
            <li>Тафтиш-1да иштирок этган</li>
        @endif
    </ul>
</div>
