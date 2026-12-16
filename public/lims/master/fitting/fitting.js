/**
 * Master Fitting: jenis fitting -> simbol dimensi & ukuran -> spesifikasi
 * (min/toleransi/max) per ukuran x simbol. Semua perubahan tercatat di tab
 * Riwayat karena server menulisnya lewat FittingMasterWriter.
 *
 * Penambahan & pengubahan jenis/simbol/ukuran dilakukan di modal, bukan
 * form yang menempel di halaman; tabel hanya menampilkan data dengan tombol
 * ikon ubah/hapus.
 */
var fittingCurrent = null

/**
 * Select bawaan terpotong tingginya di modal (sama seperti dropdown BE/TS
 * dulu), jadi semua select di halaman ini dijadikan select2. dropdownParent
 * WAJIB diarahkan ke modalnya: tanpa itu panel select2 dirender ke <body>
 * sehingga Bootstrap menganggap kliknya di luar modal dan menutup panel.
 */
function initFittingSelect2(selector, modalSelector) {
    $(selector).each(function () {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy')
        }
    })
    $(selector).select2({ width: '100%', dropdownParent: $(modalSelector) })
}

$(document).ready(function () {
    loadFittingList()
    initFittingSelect2('#fitting_status', '#fittingTypeModal')
    initFittingSelect2('#fitting_symbol_status', '#fittingSymbolModal')
    initFittingSelect2('#fitting_size_status', '#fittingSizeModal')
})

function loadFittingList() {
    getCallbackNoSwal('getFittings', { search: $('#fitting_search').val() }, function (response) {
        var html = ''
        ;(response.data || []).forEach(function (fitting) {
            html += '<a href="#" class="list-group-item list-group-item-action fitting-item' +
                (fittingCurrent && fittingCurrent.id === fitting.id ? ' is-active' : '') +
                '" data-id="' + fitting.id + '">' +
                '<b>' + escapeHtml(fitting.name) + '</b>' +
                '<small class="text-muted d-block">' + fitting.symbol_count + ' simbol · ' + fitting.size_count + ' ukuran' +
                (parseInt(fitting.status) === 1 ? '' : ' · nonaktif') + '</small></a>'
        })
        $('#fitting_list').html(html || '<div class="fitting-empty">Belum ada jenis fitting.</div>')
    })
}

$('#fitting_search').on('input', function () {
    loadFittingList()
})

$(document).on('click', '.fitting-item', function (event) {
    event.preventDefault()
    loadFittingDetail($(this).data('id'))
})

function loadFittingDetail(id) {
    getCallbackNoSwal('getFittingDetail', { id: id }, function (response) {
        fittingCurrent = response.data
        $('#symbol_panel_title').text('Simbol Dimensi · ' + response.data.name)
        $('#btn_edit_fitting, #btn_add_symbol, #btn_add_size').prop('disabled', false)
        renderFittingSymbols(response.data)
        renderFittingSizes(response.data)
        renderFittingSpecs(response.data, response.specs || [])
        loadFittingLogs(id)
        $('.fitting-item').removeClass('is-active')
        $('.fitting-item[data-id="' + id + '"]').addClass('is-active')
    })
}

function clearFittingErrors() {
    $('.message_error, .code_error, .name_error, .measurement_count_error, .symbol_error, .order_error, .uom_error, .size_error, .status_error').html('')
}

/* ---------- jenis (modal) ---------- */

$('#btn_add_fitting').on('click', function () {
    clearFittingErrors()
    $('#fittingTypeModalTitle').text('Tambah Jenis Fitting')
    $('#fitting_id').val('')
    $('#fitting_code').val('')
    $('#fitting_name').val('')
    $('#fitting_measurement_count').val(5)
    $('#fitting_status').val(1).trigger('change')
    $('#fittingTypeModal').modal('show')
})

$('#btn_edit_fitting').on('click', function () {
    if (!fittingCurrent) return
    clearFittingErrors()
    $('#fittingTypeModalTitle').text('Ubah Jenis Fitting')
    $('#fitting_id').val(fittingCurrent.id)
    $('#fitting_code').val(fittingCurrent.code)
    $('#fitting_name').val(fittingCurrent.name)
    $('#fitting_measurement_count').val(fittingCurrent.measurement_count)
    $('#fitting_status').val(fittingCurrent.status).trigger('change')
    $('#fittingTypeModal').modal('show')
})

$('#btn_save_fitting').on('click', function () {
    postCallback('saveFitting', {
        id: $('#fitting_id').val() || null,
        code: $('#fitting_code').val(),
        name: $('#fitting_name').val(),
        measurement_count: $('#fitting_measurement_count').val(),
        status: $('#fitting_status').val()
    }, function (response) {
        swal.close()
        clearFittingErrors()
        $('#fittingTypeModal').modal('hide')
        toastr['success'](response.meta.message)
        loadFittingList()
        loadFittingDetail(response.data.id)
    })
})

/* ---------- simbol ---------- */

function renderFittingSymbols(fitting) {
    var rows = ''
    ;(fitting.symbols_relation || []).forEach(function (symbol) {
        rows += '<tr>' +
            '<td><b>' + escapeHtml(symbol.symbol) + '</b></td>' +
            '<td>' + symbol.order + '</td>' +
            '<td>' + escapeHtml(symbol.uom || '-') + '</td>' +
            '<td>' + statusFittingBadge(symbol.status) + '</td>' +
            '<td class="text-right">' +
                '<button type="button" class="btn btn-sm btn-outline-primary btn-icon-action btn-edit-symbol" data-id="' + symbol.id + '" title="Ubah simbol"><i class="fa-solid fa-pen-to-square"></i></button> ' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-icon-action btn-delete-fitting" data-target="symbol" data-id="' + symbol.id + '" title="Hapus simbol"><i class="fa-solid fa-trash"></i></button>' +
            '</td></tr>'
    })

    $('#fitting_symbols').html(
        rows
            ? '<table class="table table-sm"><thead class="thead-light"><tr>' +
              '<th>Simbol</th><th style="width:80px">Urutan</th><th style="width:90px">Satuan</th><th style="width:90px">Status</th><th style="width:90px"></th>' +
              '</tr></thead><tbody>' + rows + '</tbody></table>'
            : '<div class="fitting-empty">Belum ada simbol. Tambahkan lewat tombol + di atas.</div>'
    )
}

$('#btn_add_symbol').on('click', function () {
    if (!fittingCurrent) return
    clearFittingErrors()
    $('#fittingSymbolModalTitle').text('Tambah Simbol · ' + fittingCurrent.name)
    $('#fitting_symbol_id').val('')
    $('#fitting_symbol').val('')
    $('#fitting_symbol_order').val((fittingCurrent.symbols_relation || []).length + 1)
    $('#fitting_symbol_uom').val('mm')
    $('#fitting_symbol_status').val(1).trigger('change')
    $('#fittingSymbolModal').modal('show')
})

$(document).on('click', '.btn-edit-symbol', function () {
    var symbol = (fittingCurrent.symbols_relation || []).find(function (item) {
        return item.id === $(this).data('id')
    }.bind(this))
    if (!symbol) return

    clearFittingErrors()
    $('#fittingSymbolModalTitle').text('Ubah Simbol · ' + fittingCurrent.name)
    $('#fitting_symbol_id').val(symbol.id)
    $('#fitting_symbol').val(symbol.symbol)
    $('#fitting_symbol_order').val(symbol.order)
    $('#fitting_symbol_uom').val(symbol.uom)
    $('#fitting_symbol_status').val(symbol.status).trigger('change')
    $('#fittingSymbolModal').modal('show')
})

$('#btn_save_fitting_symbol').on('click', function () {
    postCallback('saveFittingSymbol', {
        id: $('#fitting_symbol_id').val() || null,
        fitting_id: fittingCurrent.id,
        symbol: $('#fitting_symbol').val(),
        order: $('#fitting_symbol_order').val(),
        uom: $('#fitting_symbol_uom').val(),
        status: $('#fitting_symbol_status').val()
    }, function (response) {
        swal.close()
        clearFittingErrors()
        $('#fittingSymbolModal').modal('hide')
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
        loadFittingList()
    })
})

/* ---------- ukuran ---------- */

function renderFittingSizes(fitting) {
    var rows = ''
    ;(fitting.sizes_relation || []).forEach(function (size) {
        rows += '<tr>' +
            '<td><b>' + escapeHtml(size.size) + '</b></td>' +
            '<td>' + statusFittingBadge(size.status) + '</td>' +
            '<td class="text-right">' +
                '<button type="button" class="btn btn-sm btn-outline-primary btn-icon-action btn-edit-size" data-id="' + size.id + '" title="Ubah ukuran"><i class="fa-solid fa-pen-to-square"></i></button> ' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-icon-action btn-delete-fitting" data-target="size" data-id="' + size.id + '" title="Hapus ukuran"><i class="fa-solid fa-trash"></i></button>' +
            '</td></tr>'
    })

    $('#fitting_sizes').html(
        rows
            ? '<table class="table table-sm"><thead class="thead-light"><tr>' +
              '<th>Ukuran</th><th style="width:90px">Status</th><th style="width:90px"></th>' +
              '</tr></thead><tbody>' + rows + '</tbody></table>'
            : '<div class="fitting-empty">Belum ada ukuran. Tambahkan lewat tombol + di atas.</div>'
    )
}

$('#btn_add_size').on('click', function () {
    if (!fittingCurrent) return
    clearFittingErrors()
    $('#fittingSizeModalTitle').text('Tambah Ukuran · ' + fittingCurrent.name)
    $('#fitting_size_id').val('')
    $('#fitting_size').val('')
    $('#fitting_size_status').val(1).trigger('change')
    $('#fittingSizeModal').modal('show')
})

$(document).on('click', '.btn-edit-size', function () {
    var size = (fittingCurrent.sizes_relation || []).find(function (item) {
        return item.id === $(this).data('id')
    }.bind(this))
    if (!size) return

    clearFittingErrors()
    $('#fittingSizeModalTitle').text('Ubah Ukuran · ' + fittingCurrent.name)
    $('#fitting_size_id').val(size.id)
    $('#fitting_size').val(size.size)
    $('#fitting_size_status').val(size.status).trigger('change')
    $('#fittingSizeModal').modal('show')
})

$('#btn_save_fitting_size').on('click', function () {
    postCallback('saveFittingSize', {
        id: $('#fitting_size_id').val() || null,
        fitting_id: fittingCurrent.id,
        size: $('#fitting_size').val(),
        status: $('#fitting_size_status').val()
    }, function (response) {
        swal.close()
        clearFittingErrors()
        $('#fittingSizeModal').modal('hide')
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
        loadFittingList()
    })
})

/* ---------- spesifikasi ---------- */

function renderFittingSpecs(fitting, specs) {
    var symbols = (fitting.symbols_relation || []).filter(function (symbol) {
        return parseInt(symbol.status) === 1
    })

    if (!symbols.length) {
        $('#fitting_specs').html('<div class="fitting-empty">Tambahkan simbol dulu di tab Simbol.</div>')
        return
    }

    var byKey = {}
    specs.forEach(function (spec) {
        byKey[spec.size_id + '-' + spec.symbol_id] = spec
    })

    var head = '<tr><th rowspan="2" style="vertical-align:bottom">Ukuran</th>'
    var sub = '<tr>'
    symbols.forEach(function (symbol) {
        head += '<th colspan="3" class="text-center">' + escapeHtml(symbol.symbol) +
            (symbol.uom ? ' <small class="text-muted">(' + escapeHtml(symbol.uom) + ')</small>' : '') + '</th>'
        sub += '<th class="text-center">Min</th><th class="text-center">Tol</th><th class="text-center">Max</th>'
    })
    head += '<th rowspan="2"></th></tr>'
    sub += '</tr>'

    var body = ''
    ;(fitting.sizes_relation || []).forEach(function (size) {
        body += '<tr data-size-id="' + size.id + '"><td><b>' + escapeHtml(size.size) + '</b></td>'
        symbols.forEach(function (symbol) {
            var spec = byKey[size.id + '-' + symbol.id] || {}
            ;['min', 'toleransi', 'max'].forEach(function (field) {
                var value = spec[field] === null || spec[field] === undefined ? '' : spec[field]
                body += '<td><input class="form-control form-control-sm spec-input" ' +
                    'data-symbol-id="' + symbol.id + '" data-field="' + field + '" value="' + escapeHtml(String(value)) + '"></td>'
            })
        })
        body += '<td class="text-right"><button type="button" class="btn btn-sm btn-success btn-icon-action btn-save-specs" title="Simpan baris ini"><i class="fa-solid fa-floppy-disk"></i></button></td></tr>'
    })

    $('#fitting_specs').html(
        '<div class="table-responsive"><table class="table table-sm table-bordered fitting-spec-table"><thead class="thead-light">' +
        head + sub + '</thead><tbody>' +
        (body || '<tr><td class="fitting-empty">Tambahkan ukuran dulu di tab Ukuran.</td></tr>') +
        '</tbody></table></div>'
    )
}

$(document).on('click', '.btn-save-specs', function () {
    var row = $(this).closest('tr')
    var bySymbol = {}

    row.find('.spec-input').each(function () {
        var symbolId = $(this).data('symbol-id')
        bySymbol[symbolId] = bySymbol[symbolId] || { symbol_id: symbolId }
        bySymbol[symbolId][$(this).data('field')] = $(this).val()
    })

    postCallback('saveFittingSpecs', {
        size_id: row.data('size-id'),
        specs: Object.keys(bySymbol).map(function (key) { return bySymbol[key] })
    }, function (response) {
        swal.close()
        clearFittingErrors()
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
    })
})

/* ---------- hapus ---------- */

$(document).on('click', '.btn-delete-fitting', function () {
    if (!confirm('Hapus data ini? Yang spesifikasinya sudah terisi tidak bisa dihapus, cukup dinonaktifkan.')) {
        return
    }

    postCallback('deleteFittingRecord', {
        target_type: $(this).data('target'),
        id: $(this).data('id')
    }, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        loadFittingDetail(fittingCurrent.id)
        loadFittingList()
    })
})

/* ---------- riwayat ---------- */

function statusFittingBadge(status) {
    return parseInt(status) === 1
        ? '<span class="lims-status badge badge-success">Aktif</span>'
        : '<span class="lims-status badge badge-secondary">Nonaktif</span>'
}

function loadFittingLogs(fittingId) {
    getCallbackNoSwal('getFittingLogs', { fitting_id: fittingId }, function (response) {
        var rows = ''
        ;(response.data || []).forEach(function (log) {
            rows += '<tr>' +
                '<td>' + escapeHtml(log.created_at) + '</td>' +
                '<td>' + escapeHtml(log.target_label) + '</td>' +
                '<td><span class="badge badge-light">' + escapeHtml(log.action) + '</span></td>' +
                '<td>' + escapeHtml(log.field || '-') + '</td>' +
                '<td><s class="text-muted">' + escapeHtml(log.old_value === null ? '—' : log.old_value) + '</s> → <b>' +
                    escapeHtml(log.new_value === null ? '—' : log.new_value) + '</b></td>' +
                '<td>' + escapeHtml(log.user_relation ? log.user_relation.name : '-') + '</td>' +
                '</tr>'
        })

        $('#fitting_logs').html(
            '<table class="table table-sm"><thead class="thead-light"><tr>' +
            '<th>Waktu</th><th>Target</th><th>Aksi</th><th>Field</th><th>Sebelum → Sesudah</th><th>Oleh</th>' +
            '</tr></thead><tbody>' +
            (rows || '<tr><td colspan="6" class="fitting-empty">Belum ada perubahan.</td></tr>') +
            '</tbody></table>'
        )
    })
}

/* ---------- import ---------- */

function fittingImportFormData() {
    var file = $('#fitting_import_file')[0].files[0]
    if (!file) {
        toastr['warning']('Pilih file dulu.')
        return null
    }

    var form = new FormData()
    form.append('upload_file', file)

    return form
}

$('#btn_preview_import').on('click', function () {
    var form = fittingImportFormData()
    if (!form) return

    postAttachment('previewFittingSpecImport', form, true, function (response) {
        swal.close()
        var data = response.data
        var html = '<div class="alert alert-info py-2" style="font-size:11px">' +
            '<b>' + data.changed + '</b> baris akan diubah · ' +
            data.unchanged + ' sudah sama · ' +
            data.issues.length + ' bermasalah.</div>'

        if (data.issues.length) {
            html += '<div class="text-danger" style="font-size:11px"><b>Baris bermasalah:</b><ul class="pl-4 mb-0">'
            data.issues.forEach(function (issue) {
                html += '<li>Baris ' + issue.line + ': ' + escapeHtml(issue.message) + '</li>'
            })
            html += '</ul></div>'
        }

        $('#fitting_import_result').html(html)
        $('#btn_apply_import').prop('disabled', data.changed === 0)
    })
})

$('#btn_apply_import').on('click', function () {
    var form = fittingImportFormData()
    if (!form) return

    postAttachment('importFittingSpec', form, true, function (response) {
        swal.close()
        toastr['success'](response.meta.message)
        $('#btn_apply_import').prop('disabled', true)
        $('#fitting_import_file').val('')
        $('#fitting_import_result').html(
            '<div class="alert alert-success py-2" style="font-size:11px">' +
            response.data.applied + ' baris tersimpan.</div>'
        )
        if (fittingCurrent) {
            loadFittingDetail(fittingCurrent.id)
        }
        loadFittingList()
    })
})
