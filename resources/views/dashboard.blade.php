@extends('layouts.app')

@section('content')
    @include('layouts.headers.cards')
    <style>
        /* Dashboard = lembar kendali shift: antrean yang harus dikerjakan jadi
           isi utama halaman, angka dibaca seperti pembacaan alat. Tidak ada
           permukaan dekoratif dan tidak ada kalimat yang menjelaskan UI. */
        :root {
            --qc-ink: #0f1d26;
            --qc-muted: #5c6b73;
            --qc-rule: #e3e8e9;
            --qc-teal: #179bae;
            --qc-amber: #b45309;
            --qc-flag: #c0392b;
        }
        /* angka & kode transaksi pakai mono bertabular: seluruh produk ini
           berisi hasil ukur dan dokumen berkode, persis kegunaan mono */
        .qc-mono {
            font-family: ui-monospace, SFMono-Regular, "JetBrains Mono", Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }
        .qc-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .09em;
            text-transform: uppercase;
            color: var(--qc-muted);
            margin: 0;
        }

        .qc-dash { margin-top: 1.5rem; }

        /* --- strip angka --- */
        .qc-readout {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            background: #fff;
            border: 1px solid var(--qc-rule);
            border-radius: 10px;
            box-shadow: 0 12px 30px rgba(15, 29, 38, .08);
            overflow: hidden;
        }
        .qc-readout__cell {
            padding: 1.1rem 1.35rem;
            border-left: 1px solid var(--qc-rule);
            min-width: 0;
        }
        .qc-readout__cell:first-child { border-left: 0; }
        .qc-readout__value {
            display: block;
            margin-top: .3rem;
            font-size: 30px;
            font-weight: 700;
            line-height: 1;
            color: var(--qc-ink);
        }
        .qc-readout__value--flag { color: var(--qc-flag); }
        .qc-readout__stamp {
            grid-column: 1 / -1;
            display: flex;
            flex-wrap: wrap;
            gap: .5rem 1rem;
            justify-content: space-between;
            padding: .5rem 1.35rem;
            border-top: 1px solid var(--qc-rule);
            background: #fbfcfc;
            font-size: 10px;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--qc-muted);
        }

        /* --- panel --- */
        .qc-panel {
            background: #fff;
            border: 1px solid var(--qc-rule);
            border-radius: 10px;
            box-shadow: 0 12px 30px rgba(15, 29, 38, .06);
        }
        .qc-panel__head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--qc-rule);
        }
        .qc-panel__title {
            margin: 0;
            font-size: 13px;
            font-weight: 700;
            color: var(--qc-ink);
        }
        .qc-panel__body { padding: .5rem 0; }

        /* --- antrean approval --- */
        #apporval_container {
            list-style: none;
            margin: 0;
            padding: 0;
            max-height: 29rem;
            overflow-y: auto;
            /* garis umur baris terakhir menonjol 1px; tanpa ini scrollbar
               muncul walau antreannya pendek */
            padding-bottom: 2px;
        }
        .qc-queue__row {
            position: relative;
            display: grid;
            grid-template-columns: 2.6rem minmax(0, 1fr) auto auto;
            align-items: center;
            gap: .9rem;
            padding: .75rem 1.25rem;
            border-bottom: 1px solid var(--qc-rule);
        }
        #apporval_container li:last-child .qc-queue__row { border-bottom: 0; }
        .qc-queue__tag {
            display: inline-block;
            padding: .18rem 0;
            width: 2.6rem;
            text-align: center;
            border: 1px solid currentColor;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .06em;
            color: var(--qc-muted);
        }
        .qc-queue__code {
            font-size: 12px;
            font-weight: 600;
            color: var(--qc-ink);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .qc-queue__age {
            font-size: 11px;
            color: var(--qc-muted);
            white-space: nowrap;
        }
        .qc-queue__age--warn { color: var(--qc-amber); font-weight: 600; }
        .qc-queue__age--late { color: var(--qc-flag); font-weight: 700; }
        /* Garis pemisah antar baris SEKALIGUS jadi ukuran umur: makin lama
           menunggu makin panjang terisi dan makin merah. Jadi tidak ada hiasan
           tambahan — rule yang memang sudah ada yang membawa informasinya. */
        .qc-queue__meter {
            position: absolute;
            left: 0;
            right: 0;
            bottom: -1px;
            height: 2px;
        }
        .qc-queue__meter span {
            display: block;
            height: 100%;
            background: var(--qc-teal);
        }
        .qc-queue__meter span.is-warn { background: var(--qc-amber); }
        .qc-queue__meter span.is-late { background: var(--qc-flag); }
        .qc-queue__open {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            padding: 0;
            border: 1px solid var(--qc-rule);
            border-radius: 6px;
            background: #fff;
            color: var(--qc-teal);
        }
        .qc-queue__open:hover { background: var(--qc-teal); border-color: var(--qc-teal); color: #fff; }
        .qc-queue__open:focus-visible { outline: 2px solid var(--qc-teal); outline-offset: 2px; }
        .qc-empty {
            padding: 2.5rem 1.25rem;
            text-align: center;
            font-size: 12px;
            color: var(--qc-muted);
        }

        .qc-chart { position: relative; height: 230px; padding: .35rem 1rem 1rem; }

        @media (max-width: 767.98px) {
            .qc-dash { margin-top: 1rem; }
            .qc-readout { grid-template-columns: 1fr; }
            .qc-readout__cell { border-left: 0; border-top: 1px solid var(--qc-rule); }
            .qc-readout__cell:first-child { border-top: 0; }
            .qc-queue__row { grid-template-columns: 2.6rem minmax(0, 1fr) auto; gap: .6rem; }
            .qc-queue__age { grid-column: 2 / 3; font-size: 10px; }
        }
    </style>

    <div class="container-fluid qc-dash">
        <div class="qc-readout mb-4">
            <div class="qc-readout__cell">
                <p class="qc-label">Perlu persetujuan</p>
                <span class="qc-mono qc-readout__value {{ ($summary['pending'] ?? 0) > 0 ? 'qc-readout__value--flag' : '' }}">{{ $summary['pending'] ?? 0 }}</span>
            </div>
            <div class="qc-readout__cell">
                <p class="qc-label">Transaksi bulan ini</p>
                <span class="qc-mono qc-readout__value">{{ $summary['month'] ?? 0 }}</span>
            </div>
            <div class="qc-readout__cell">
                <p class="qc-label">Total tercatat</p>
                <span class="qc-mono qc-readout__value">{{ $summary['total'] ?? 0 }}</span>
            </div>
            <div class="qc-readout__stamp">
                <span class="qc-mono">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
                <span class="qc-mono">{{ auth()->user()->getRoleNames()->implode(' · ') ?: 'Tanpa role' }}</span>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-7 mb-4">
                <div class="qc-panel">
                    <div class="qc-panel__head">
                        <p class="qc-panel__title">Antrean persetujuan Anda</p>
                    </div>
                    <div class="qc-panel__body">
                        <ul id="apporval_container"></ul>
                    </div>
                </div>
            </div>

            <div class="col-xl-5 mb-4">
                @include('dashboard.charts')
            </div>
        </div>

        @include('layouts.footers.auth')
    </div>
    @include('transaction.inspection.goods.modal.add-wall_thickness')
    @include('transaction.inspection.material.modal.detail-pellet')
    @include('transaction.inspection.material.modal.detail-resin')
    @include('dashboard.modal.approval.laboratory.detail-laboratory')
    @include('dashboard.modal.approval.resales.detail-resales')
@endsection
@push('js')
    <script src="{{ asset('lims') }}/dashboard/dashboard.js?v={{ filemtime(public_path('lims/dashboard/dashboard.js')) }}"></script>
@endpush
