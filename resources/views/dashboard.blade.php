@extends('layouts.app')

@section('content')
    @include('layouts.headers.cards')
    @php
        $modules = $charts['modules'] ?? [];
        $totalTransaksi = array_sum(array_column($modules, 'value'));
    @endphp
    <style>
        /* Dashboard = lembar kendali. Antrean approval di sini bukan "tugas
           hari ini" melainkan TUNGGAKAN (data nyata: 7 s/d 121 hari), jadi umur
           dipakai sebagai kunci urut dan dibaca duluan, bukan jadi hiasan. */
        :root {
            --qc-ink: #10212b;
            --qc-muted: #64747d;
            --qc-rule: #e4e9ea;
            --qc-teal: #179bae;
            --qc-amber: #b45309;
            --qc-flag: #b42318;
        }
        .qc-mono {
            font-family: ui-monospace, SFMono-Regular, "JetBrains Mono", Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }
        .qc-label {
            margin: 0;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .09em;
            text-transform: uppercase;
            color: var(--qc-muted);
        }

        /* Pita kosong bawaan layout dipakai jadi kepala halaman, bukan dibiarkan
           jadi 100px warna tanpa isi. Warnanya disamakan dengan navbar supaya
           keduanya terbaca sebagai satu bidang. */
        /* #navbar-main position:absolute — pita bawaanlah yang menyediakan ruang
           di bawahnya. Pita dilepas, ruang itu dipikul padding strip ini; karena
           warnanya sama dengan navbar, keduanya terbaca sebagai satu bidang. */
        .header.bg-success { display: none; }
        .qc-topstrip {
            padding: calc(76px + .5rem) 1.5rem 1.1rem;
            background: #179bae;
            color: rgba(255, 255, 255, .82);
        }
        .qc-topstrip__head {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: .25rem 1.5rem;
        }
        .qc-topstrip__title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }
        .qc-topstrip__meta { font-size: 11px; letter-spacing: .04em; }
        .qc-topstrip__meta b { font-weight: 700; color: #fff; }
        /* Angka tinggal di dalam pita, bukan jadi tiga kotak putih sendiri —
           pitanya jadi terpakai, dan badan halaman tetap untuk antrean+chart. */
        .qc-figures {
            display: flex;
            flex-wrap: wrap;
            gap: 1.75rem;
            margin-top: .9rem;
            padding-top: .85rem;
            border-top: 1px solid rgba(255, 255, 255, .22);
        }
        .qc-figures__label {
            margin: 0 0 .15rem;
            font-size: 10px !important;
            font-weight: 300;
            letter-spacing: .09em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, .78);
        }
        .qc-figures__value { font-size: 20px; font-weight: 700; color: #fff; line-height: 1; }

        .qc-dash { margin-top: 1.1rem; padding-bottom: 1rem; }

        .qc-panel {
            background: #fff;
            border: 1px solid var(--qc-rule);
            border-radius: 10px;
            box-shadow: 0 10px 26px rgba(16, 33, 43, .07);
        }
        .qc-panel__head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding: .8rem 1.1rem;
            border-bottom: 1px solid var(--qc-rule);
        }
        .qc-panel__title {
            margin: 0;
            font-size: 12px;
            font-weight: 700;
            color: var(--qc-ink);
        }
        .qc-count { font-size: 13px; font-weight: 700; color: var(--qc-ink); }
        .qc-count--flag { color: var(--qc-flag); }

        /* --- antrean --- */
        #apporval_container {
            list-style: none;
            margin: 0;
            padding: 0;
            max-height: 24rem;
            overflow-y: auto;
        }
        .qc-row {
            display: grid;
            grid-template-columns: 4.6rem 2.4rem minmax(0, 1fr) 1.9rem;
            align-items: center;
            gap: .75rem;
            padding: .5rem 1.1rem;
            border-bottom: 1px solid var(--qc-rule);
        }
        #apporval_container li:last-child .qc-row { border-bottom: 0; }
        .qc-row:hover { background: #fafbfb; }
        /* umur dibaca duluan: itu kunci urutnya */
        .qc-row__age {
            text-align: right;
            font-size: 12px;
            font-weight: 700;
            color: var(--qc-ink);
            white-space: nowrap;
        }
        .qc-row__age--warn { color: var(--qc-amber); }
        .qc-row__age--late { color: var(--qc-flag); }
        .qc-row__tag {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .05em;
            text-align: center;
            padding: .1rem 0;
            border: 1px solid var(--qc-rule);
            border-radius: 3px;
            color: var(--qc-muted);
        }
        .qc-row__code {
            font-size: 12px;
            color: var(--qc-ink);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .qc-row__open {
            width: 24px;
            height: 24px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: var(--qc-muted);
            font-size: 11px;
        }
        .qc-row__open:hover { background: var(--qc-teal); color: #fff; }
        .qc-row__open:focus-visible { outline: 2px solid var(--qc-teal); outline-offset: 1px; }
        .qc-empty { padding: 2rem 1.1rem; text-align: center; font-size: 12px; color: var(--qc-muted); }

        /* --- blok angka & chart --- */
        .qc-figure {
            display: flex;
            align-items: baseline;
            gap: .4rem;
            padding: .75rem 1.1rem .25rem;
        }
        .qc-figure__value { font-size: 22px; font-weight: 700; line-height: 1; color: var(--qc-ink); }
        .qc-figure__note { font-size: 11px; color: var(--qc-muted); }

        .qc-donut { position: relative; height: 150px; padding: 0 1.1rem; }
        .qc-donut__center {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            font-size: 17px;
            font-weight: 700;
            color: var(--qc-ink);
        }
        .qc-legend { padding: .5rem 1.1rem .9rem; }
        .qc-legend__item {
            display: grid;
            grid-template-columns: .5rem minmax(0, 1fr) auto;
            align-items: center;
            gap: .5rem;
            padding: .2rem 0;
            font-size: 11px;
            color: var(--qc-muted);
        }
        .qc-legend__dot { width: .5rem; height: .5rem; border-radius: 50%; }
        .qc-legend__value { font-weight: 700; color: var(--qc-ink); }
        .qc-trend { position: relative; height: 140px; padding: 0 .6rem .6rem; }

        @media (max-width: 767.98px) {
            /* di bawah md navbar menciut jadi 32px (bukan 76px), jadi jarak
               amannya ikut menciut — sama polanya dengan pt-2/pt-md-6 bawaan */
            .qc-topstrip {
                padding: calc(32px + .45rem) 1rem .8rem;
                font-size: 10px;
            }
            .qc-row { grid-template-columns: 4.2rem 2.2rem minmax(0, 1fr) 1.7rem; gap: .5rem; }
        }
    </style>

    <div class="qc-topstrip">
        <div class="qc-topstrip__head">
            <h1 class="qc-topstrip__title">Dashboard</h1>
            <span class="qc-mono qc-topstrip__meta">
                {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }} ·
                <b>{{ auth()->user()->name }}</b> · {{ auth()->user()->getRoleNames()->implode(' · ') ?: 'Tanpa role' }}
            </span>
        </div>
        <div class="qc-figures">
            <div>
                <p class="qc-figures__label">Perlu persetujuan</p>
                <span class="qc-mono qc-figures__value">{{ $summary['pending'] ?? 0 }}</span>
            </div>
            <div>
                <p class="qc-figures__label">Transaksi bulan ini</p>
                <span class="qc-mono qc-figures__value">{{ $summary['month'] ?? 0 }}</span>
            </div>
            <div>
                <p class="qc-figures__label">Total tercatat</p>
                <span class="qc-mono qc-figures__value">{{ $summary['total'] ?? 0 }}</span>
            </div>
        </div>
    </div>

    <div class="container-fluid qc-dash">
        <div class="row">
            <div class="col-xl-7 mb-4">
                <div class="qc-panel">
                    <div class="qc-panel__head">
                        <p class="qc-panel__title">Menunggu persetujuan Anda</p>
                        <span class="qc-mono qc-count {{ ($summary['pending'] ?? 0) > 0 ? 'qc-count--flag' : '' }}">{{ $summary['pending'] ?? 0 }}</span>
                    </div>
                    <ul id="apporval_container"></ul>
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
