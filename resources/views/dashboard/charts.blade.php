@if (!empty($charts['modules']))
    <div class="qc-panel mb-4">
        <div class="qc-panel__head">
            <p class="qc-panel__title">Transaksi per modul</p>
        </div>
        <div class="qc-chart">
            <canvas id="qcModuleChart"></canvas>
        </div>
    </div>

    <div class="qc-panel">
        <div class="qc-panel__head">
            <p class="qc-panel__title">Tren 6 bulan</p>
        </div>
        <div class="qc-chart">
            <canvas id="qcTrendChart"></canvas>
        </div>
    </div>

    @push('js')
        <script>
            (function () {
                if (typeof Chart === 'undefined') return;

                var moduleData = @json($charts['modules']);
                var trendData = @json($charts['trend']);

                // --- Doughnut: komposisi per modul ---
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
                            cutoutPercentage: 70,
                            legend: {
                                display: true,
                                position: 'bottom',
                                labels: { usePointStyle: true, padding: 14, boxWidth: 8, fontSize: 11, fontColor: '#5c6b73' }
                            },
                            tooltips: {
                                enabled: true,
                                custom: null,
                                callbacks: {
                                    label: function (item, data) {
                                        var label = data.labels[item.index] || '';
                                        var val = data.datasets[0].data[item.index] || 0;
                                        return ' ' + label + ': ' + val;
                                    }
                                }
                            },
                            plugins: {
                                datalabels: {
                                    color: '#ffffff',
                                    font: { weight: 'bold', size: 12 },
                                    formatter: function (value) { return value > 0 ? value : ''; }
                                }
                            }
                        }
                    });
                }

                // --- Line: tren 6 bulan (deret tunggal) ---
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
                                backgroundColor: 'rgba(23, 155, 174, 0.12)',
                                borderWidth: 2,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: '#179bae',
                                pointBorderWidth: 2,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                fill: true,
                                lineTension: 0.3
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            legend: { display: false },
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
                                    gridLines: { color: '#eef1f2', zeroLineColor: '#e3e8e9', drawBorder: false },
                                    ticks: { beginAtZero: true, precision: 0, fontColor: '#5c6b73', fontSize: 11, padding: 8 }
                                }],
                                xAxes: [{
                                    gridLines: { display: false, drawBorder: false },
                                    ticks: { fontColor: '#5c6b73', fontSize: 11 }
                                }]
                            },
                            plugins: {
                                datalabels: { display: false }
                            }
                        }
                    });
                }
            })();
        </script>
    @endpush
@endif
