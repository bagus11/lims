@if (!empty($charts['modules']))
    @php
        $modules = $charts['modules'];
        $totalTransaksi = array_sum(array_column($modules, 'value'));
    @endphp

    <div class="qc-panel mb-4">
        <div class="qc-panel__head">
            <p class="qc-panel__title">Transaksi per modul</p>
        </div>
        <div class="qc-donut">
            <canvas id="qcModuleChart"></canvas>
            {{-- lubang donat dipakai untuk totalnya, jadi tidak perlu kartu angka sendiri --}}
            <div class="qc-donut__center qc-mono">{{ $totalTransaksi }}</div>
        </div>
        {{-- legend dirender sendiri supaya jumlah tiap modul ikut terbaca --}}
        <div class="qc-legend">
            @foreach ($modules as $module)
                <div class="qc-legend__item">
                    <span class="qc-legend__dot" style="background: {{ $module['color'] }}"></span>
                    <span>{{ $module['label'] }}</span>
                    <span class="qc-mono qc-legend__value">{{ $module['value'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="qc-panel">
        <div class="qc-panel__head">
            <p class="qc-panel__title">Tren 6 bulan</p>
            <span class="qc-mono qc-count">{{ $summary['month'] ?? 0 }}</span>
        </div>
        <div class="qc-trend">
            <canvas id="qcTrendChart"></canvas>
        </div>
    </div>

    @push('js')
        <script>
            (function () {
                if (typeof Chart === 'undefined') return;

                var moduleData = @json($modules);
                var trendData = @json($charts['trend']);

                var mEl = document.getElementById('qcModuleChart');
                if (mEl) {
                    new Chart(mEl, {
                        type: 'doughnut',
                        data: {
                            labels: moduleData.map(function (m) { return m.label; }),
                            datasets: [{
                                data: moduleData.map(function (m) { return m.value; }),
                                backgroundColor: moduleData.map(function (m) { return m.color; }),
                                borderColor: '#ffffff',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutoutPercentage: 72,
                            // legend dirender di HTML supaya bisa memuat angkanya
                            legend: { display: false },
                            tooltips: {
                                enabled: true,
                                custom: null,
                                callbacks: {
                                    label: function (item, data) {
                                        return ' ' + (data.labels[item.index] || '') + ': ' + (data.datasets[0].data[item.index] || 0);
                                    }
                                }
                            },
                            plugins: { datalabels: { display: false } }
                        }
                    });
                }

                var tEl = document.getElementById('qcTrendChart');
                if (tEl) {
                    new Chart(tEl, {
                        type: 'line',
                        data: {
                            labels: trendData.labels,
                            datasets: [{
                                label: 'Transaksi',
                                data: trendData.data,
                                borderColor: '#179bae',
                                backgroundColor: 'rgba(23, 155, 174, 0.10)',
                                borderWidth: 2,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: '#179bae',
                                pointBorderWidth: 2,
                                pointRadius: 2.5,
                                pointHoverRadius: 5,
                                fill: true,
                                lineTension: 0.3
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            legend: { display: false },
                            layout: { padding: { top: 6 } },
                            tooltips: {
                                enabled: true,
                                custom: null,
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function (item) { return ' ' + item.yLabel + ' transaksi'; }
                                }
                            },
                            scales: {
                                yAxes: [{
                                    gridLines: { color: '#eef1f2', zeroLineColor: '#e4e9ea', drawBorder: false },
                                    ticks: { beginAtZero: true, precision: 0, maxTicksLimit: 4, fontColor: '#64747d', fontSize: 10, padding: 6 }
                                }],
                                xAxes: [{
                                    gridLines: { display: false, drawBorder: false },
                                    ticks: { fontColor: '#64747d', fontSize: 10 }
                                }]
                            },
                            plugins: { datalabels: { display: false } }
                        }
                    });
                }
            })();
        </script>
    @endpush
@endif
