@php
    $ratings = $ratings ?? collect();

    // Created_at bo‘yicha sort qilamiz
    $points = $ratings->sortBy('created_at')->map(function ($item) {
        return [
            'x' => \Carbon\Carbon::parse($item['created_at'])->toIso8601String(), // vaqt
            'y' => $item['rating'], // reyting
        ];
    });
@endphp

<div id="chart" class="w-full h-[400px] mt-6"></div>

@once
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @endpush
@endonce

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const options = {
                series: [
                    {
                        name: 'Reyting',
                        data: @json($points),
                    }
                ],

                chart: {
                    height: 380,
                    type: 'area', // 🔥 SPLINE (AREA)
                    zoom: { enabled: true },
                    toolbar: {
                        show: true
                    },
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 900,
                    }
                },

                colors: ['#2563eb'], // blue-600

                stroke: {
                    curve: 'smooth', // 🔥 SPLINE EFFECT
                    width: 3,
                },

                fill: {
                    type: 'gradient', // 🔥 GRADIENT
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.45,
                        opacityTo: 0.05,
                        stops: [0, 90, 100]
                    }
                },

                markers: {
                    size: 4,
                    strokeWidth: 2,
                    hover: { size: 6 }
                },

                dataLabels: {
                    enabled: false,
                },

                grid: {
                    borderColor: '#e5e7eb',
                    strokeDashArray: 4,
                    padding: {
                        left: 10,
                        right: 10,
                    }
                },

                xaxis: {
                    type: 'datetime',
                    labels: {
                        datetimeUTC: false,
                        format: 'dd.MM.yyyy',
                    }
                },

                yaxis: {
                    min: 0,
                    max: 100,
                    tickAmount: 5,
                    title: {
                        text: 'Reyting bali',
                        style: {
                            fontSize: '13px',
                            fontWeight: 600,
                        }
                    }
                },

                tooltip: {
                    theme: 'light',
                    x: {
                        format: 'dd.MM.yyyy HH:mm',
                    },
                    y: {
                        formatter: val => `${val} балл`,
                    }
                },

                legend: {
                    show: true,
                    position: 'top',
                    fontWeight: 600,
                }
            };

            const chart = new ApexCharts(
                document.querySelector("#chart"),
                options
            );
            chart.render();
        });
    </script>

@endpush
