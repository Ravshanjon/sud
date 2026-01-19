<x-filament-panels::page>
    <x-filament::card>

        {{-- FORM --}}
        {{ $this->form }}

        @if(count($this->judges) >= 2)

            <div class="mt-10">
                <div
                    x-data="{
            chart: null,
            data: @js($this->comparisonChartData),
            init() {
                this.chart = new ApexCharts(this.$refs.chart, {
                    chart: {
                        type: 'bar',
                        height: 500,
                        stacked: false,
                        toolbar: { show: true }
                    },

                    /* 🎨 10 TAGACHA RANG */
                    colors: [
                        '#3b82f6','#60a5fa','#93c5fd','#2563eb','#1d4ed8',
    '#4f46e5','#6366f1','#818cf8','#0ea5e9','#38bdf8',
    '#0284c7','#0891b2','#0d9488','#14b8a6','#64748b'
                    ],

                    series: this.data.series,

                    plotOptions: {
                        bar: {
                            columnWidth: '70%',
                            borderRadius: 6,
                            dataLabels: {
                                position: 'top'
                            }
                        }
                    },

                    dataLabels: {
                        enabled: true,
                        formatter: val => val,
                        offsetY: -14,
                        style: {
                            fontSize: '11px',
                            fontWeight: 'bold'
                        }
                    },

                    xaxis: {
                        categories: this.data.labels,
                        labels: {
                            style: { fontSize: '12px' }
                        }
                    },

                    yaxis: {
                        min: 0,
                        title: {
                            text: 'Ball'
                        }
                    },

                    legend: {
                        position: 'bottom'
                    },

                    tooltip: {
                        y: {
                            formatter: val => val + ' ball'
                        }
                    }
                });

                this.chart.render();
            }
        }"
                    x-init="init()"
                    class="max-w-7xl mx-auto"
                >
                    <div x-ref="chart"></div>
                </div>
            </div>

        @endif

    </x-filament::card>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @endpush
</x-filament-panels::page>
