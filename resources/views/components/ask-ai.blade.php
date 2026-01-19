<x-filament-panels::page>
    <div class="space-y-4">
        {{ $this->form }}

        <x-filament::button wire:click="submit" icon="heroicon-m-sparkles">
            Tahlil qilish
        </x-filament::button>

        @if($result)
            <x-filament::section heading="Tahlil natijasi (UZ)">
                <div class="text-sm">
                    <div><b>Sudya:</b> {{ $result['judge']['full_name'] ?? '—' }}</div>
                    <div>Jami hodisalar: <b>{{ $result['metrics']['total_events'] ?? '—' }}</b>,
                        Risk (norm): <b>{{ $result['metrics']['risk_norm'] ?? '—' }}</b>,
                        Anomaliya: <b>{{ !empty($result['metrics']['anomaliya']) ? 'Ha' : 'Yo‘q' }}</b>
                    </div>
                </div>
            </x-filament::section>

            @if(!empty($result['top_categories']))
                <x-filament::section heading="Eng ko‘p xatolar">
                    <ol class="list-decimal ml-5 text-sm space-y-1">
                        @foreach($result['top_categories'] as $row)
                            <li>
                                <b>{{ $row['category'] }}</b> — {{ $row['share'] }}%
                                @if(!empty($row['laws']))
                                    <span class="text-gray-600"> ({{ implode(', ', $row['laws']) }})</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </x-filament::section>
            @endif

            @if(!empty($result['summary_text']))
                <x-filament::section heading="Xulosa">
                    <pre class="whitespace-pre-wrap text-sm">{{ $result['summary_text'] }}</pre>
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
