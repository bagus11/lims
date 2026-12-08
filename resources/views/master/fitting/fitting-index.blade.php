@extends('layouts.app')

@section('content')
    @include('layouts.headers.cards')

    <style>
        /* Skala huruf mengikuti halaman Inspection Goods/Material:
           judul kartu 14px/700, label 11px/300, isi tabel & input 9px,
           tombol kecil 12px/600. */
        .fitting-tabs .nav-link { font-size: 12px; font-weight: 700; }
        .fitting-item { cursor: pointer; padding: .55rem .85rem; }
        .fitting-item.is-active { border-left: 3px solid #0f766e; background: #f1f5f9; }
        .fitting-item b { font-size: 12px; font-weight: 700; color: #32325d; }
        .fitting-item small { font-size: 10px; font-weight: 400; }
        .fitting-panel p { font-size: 11px; font-weight: 300; color: #525f7f; margin-bottom: .35rem; }
        .fitting-panel table th { font-size: 9px; font-weight: 700; text-transform: uppercase; }
        .fitting-panel table td { font-size: 9px; vertical-align: middle; }
        .fitting-panel .fitting-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: .5rem;
        }
        .fitting-panel .fitting-toolbar b { font-size: 12px; color: #32325d; }
        /* tombol aksi per baris: ikon saja, tanpa teks */
        .fitting-panel .btn-icon-action {
            width: 26px;
            height: 26px;
            padding: 0;
            line-height: 24px;
            font-size: 10px;
        }
        .fitting-spec-table th { white-space: nowrap; }
        .fitting-spec-table td input { min-width: 70px; }
        .fitting-empty { color: #94a3b8; padding: 1rem; font-size: 11px; font-weight: 300; }
    </style>

    <div class="row mx-2 mt-4 d-flex justify-content-center">
      <div class="col-12">
        <div class="card">
            <div class="card-header">
                <strong class="cardTitle">Master Fitting</strong>
                <p class="mb-0">Kelola jenis fitting, simbol dimensi, ukuran, dan spesifikasinya.</p>
            </div>
            <div class="card-body fitting-panel">
                <div class="row">
                    <div class="col-md-4">
                        <div class="d-flex mb-2">
                            <input type="text" id="fitting_search" class="form-control form-control-sm mr-2" placeholder="Cari jenis fitting">
                            <button type="button" class="btn btn-sm btn-success" id="btn_add_fitting" title="Tambah jenis fitting">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                        <div id="fitting_list" class="list-group" style="max-height:620px; overflow-y:auto"></div>
                    </div>

                    <div class="col-md-8">
                        <ul class="nav nav-pills fitting-tabs mb-3" id="fitting_tabs">
                            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab_symbols">Simbol</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_sizes">Ukuran</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_specs">Spesifikasi</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_import">Import</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_logs">Riwayat</a></li>
                        </ul>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="tab_symbols">
                                <div class="fitting-toolbar">
                                    <b id="symbol_panel_title">Simbol Dimensi</b>
                                    <span>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn_edit_fitting" title="Ubah jenis fitting" disabled>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success" id="btn_add_symbol" title="Tambah simbol" disabled>
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </span>
                                </div>
                                <div id="fitting_symbols"><div class="fitting-empty">Pilih jenis fitting di sebelah kiri.</div></div>
                            </div>

                            <div class="tab-pane fade" id="tab_sizes">
                                <div class="fitting-toolbar">
                                    <b>Ukuran</b>
                                    <button type="button" class="btn btn-sm btn-success" id="btn_add_size" title="Tambah ukuran" disabled>
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>
                                <div id="fitting_sizes"><div class="fitting-empty">Pilih jenis fitting di sebelah kiri.</div></div>
                            </div>

                            <div class="tab-pane fade" id="tab_specs">
                                <div id="fitting_specs"><div class="fitting-empty">Pilih jenis fitting di sebelah kiri.</div></div>
                            </div>

                            <div class="tab-pane fade" id="tab_import">
                                <p>
                                    Format file: <b>jenis, ukuran, simbol, min, toleransi, max</b> — satu baris per simbol.
                                    Unduh template di bawah supaya strukturnya sudah benar, tinggal isi angkanya.
                                </p>
                                <div class="mb-3">
                                    <a href="{{ route('downloadFittingSpecTemplate') }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa-solid fa-file-excel mr-1"></i> Template xlsx
                                    </a>
                                    <a href="{{ route('downloadFittingSpecTemplateCsv') }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa-solid fa-file-csv mr-1"></i> Template csv
                                    </a>
                                </div>
                                <input type="file" id="fitting_import_file" class="form-control-file mb-2" accept=".xlsx,.xls,.csv">
                                <button type="button" class="btn btn-sm btn-secondary" id="btn_preview_import">
                                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Pratinjau
                                </button>
                                <button type="button" class="btn btn-sm btn-success" id="btn_apply_import" disabled>
                                    <i class="fa-solid fa-check mr-1"></i> Simpan Import
                                </button>
                                <div id="fitting_import_result" class="mt-3"></div>
                            </div>

                            <div class="tab-pane fade" id="tab_logs">
                                <div id="fitting_logs"><div class="fitting-empty">Pilih jenis fitting di sebelah kiri.</div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>

    @include('master.fitting.modal.fitting-type')
    @include('master.fitting.modal.fitting-symbol')
    @include('master.fitting.modal.fitting-size')
@endsection

@push('js')
    <script src="{{ asset('lims') }}/master/fitting/fitting.js?v={{ filemtime(public_path('lims/master/fitting/fitting.js')) }}"></script>
@endpush
