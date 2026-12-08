/**
 * Master Fitting: jenis fitting -> simbol dimensi & ukuran -> spesifikasi
 * (min/toleransi/max) per ukuran x simbol. Semua perubahan tercatat di tab
 * Riwayat karena server menulisnya lewat FittingMasterWriter.
 */
var fittingCurrent = null

$(document).ready(function () {
    loadFittingList()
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
        fillFittingForm(response.data)
        renderFittingSymbols(response.data)
        renderFittingSizes(response.data)
        renderFittingSpecs(response.data, response.specs || [])
        loadFittingLogs(id)
        $('.fitting-item').removeClass('is-active')
        $('.fitting-item[data-id="' + id + '"]').addClass('is-active')
    })
}

/* ---------- jenis ---------- */

$('#btn_add_fitting').on('click', function () {
    $('#fitting_id').val('')
    $('#fitting_code').val('')
    $('#fitting_name').val('')
    $('#fitting_measurement_count').val(5)
    $('#fitting_status').val(1)
    $('#fitting_form').show()
})

$('#btn_cancel_fitting').on('click', function () {
    $('#fitting_form').hide()
})

function fillFittingForm(fitting) {
    $('#fitting_id').val(fitting.id)
    $('#fitting_code').val(fitting.code)
    $('#fitting_name').val(fitting.name)
    $('#fitting_measurement_count').val(fitting.measurement_count)
    $('#fitting_status').val(fitting.status)
    $('#fitting_form').show()
}

$('#btn_save_fitting').on('click', function () {
    postCallback('saveFitting', {
        id: $('#fitting_id').val() || null,
        code: $('#fitting_code').val(),
        name: $('#fitting_name').val(),
        measurement_count: $('#fitting_measurement_count').val(),
        status: $('#fitting_status').val()
    }, function (response) {
        swal.close()
        $('.message_error').html('')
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
            '<td><input class="form-control form-control-sm sym-symbol" value="' + escapeHtml(symbol.symbol) + '"></td>' +
            '<td><input type="number" class="form-control form-control-sm sym-order" value="' + symbol.order + '"></td>' +
            '<td><input class="form-control form-control-sm sym-uom" value="' + escapeHtml(symbol.uom || '') + '"></td>' +
            '<td><select class="form-control form-control-sm sym-status">' +
                '<option value="1"' + (parseInt(symbol.status) === 1 ? ' selected' : '') + '>Aktif</option>' +
                '<option value="0"' + (parseInt(symbol.status) === 0 ? ' selected' : '') + '>Nonaktif</option>' +
            '</select></td>' +
            '<td class="text-right">' +
                '<button type="button" class="btn btn-sm btn-success btn-save-symbol" data-id="' + symbol.id + '">Simpan</button> ' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-delete-fitting" data-target="symbol" data-id="' + symbol.id + '">Hapus</button>' +
            '</td></tr>'
    })

    $('#fitting_symbols').html(
        '<table class="table table-sm"><thead><tr>' +
        '<th>Simbol</th><th style="width:90px">Urutan</th><th style="width:110px">Satuan</th><th style="width:130px">Status</th><th></th>' +
        '</tr></thead><tbody>' + rows +
        '<tr class="bg-light">' +
        '<td><input class="form-control form-control-sm" id="new_symbol" placeholder="mis. D"></td>' +
        '<td><input type="number" class="form-control form-control-sm" id="new_symbol_order" value="' + ((fitting.symbols_relation || []).length + 1) + '"></td>' +
        '<td><input class="form-control form-control-sm" id="new_symbol_uom" value="mm"></td>' +
        '<td></td>' +
        '<td class="text-right"><button type="button" class="btn btn-sm btn-primary" id="btn_add_symbol">Tambah</button></td>' +
        '</tr></tbody></table>'
    )
}

$(document).on('click', '#btn_add_symbol, .btn-save-symbol', function () {
    var isNew = this.id === 'btn_add_symbol'
    var row = $(this).closest('tr')

    postCallback('saveFittingSymbol', {
        id: isNew ? null : $(this).data('id'),
        fitting_id: fittingCurrent.id,
        symbol: isNew ? $('#new_symbol').val() : row.find('.sym-symbol').val(),
        order: isNew ? $('#new_symbol_order').val() : row.find('.sym-order').val(),
        uom: isNew ? $('#new_symbol_uom').val() : row.find('.sym-uom').val(),
        status: isNew ? 1 : row.find('.sym-status').val()
    }, function (response) {
        swal.close()
        $('.message_error').html('')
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
            '<td><input class="form-control form-control-sm size-value" value="' + escapeHtml(size.size) + '"></td>' +
            '<td><select class="form-control form-control-sm size-status">' +
                '<option value="1"' + (parseInt(size.status) === 1 ? ' selected' : '') + '>Aktif</option>' +
                '<option value="0"' + (parseInt(size.status) === 0 ? ' selected' : '') + '>Nonaktif</option>' +
            '</select></td>' +
            '<td class="text-right">' +
                '<button type="button" class="btn btn-sm btn-success btn-save-size" data-id="' + size.id + '">Simpan</button> ' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-delete-fitting" data-target="size" data-id="' + size.id + '">Hapus</button>' +
            '</td></tr>'
    })

    $('#fitting_sizes').html(
        '<table class="table table-sm"><thead><tr><th>Ukuran</th><th style="width:130px">Status</th><th></th></tr></thead><tbody>' +
        rows +
        '<tr class="bg-light"><td><input class="form-control form-control-sm" id="new_size" placeholder="mis. 8 X 6"></td>' +
        '<td></td><td class="text-right"><button type="button" class="btn btn-sm btn-primary" id="btn_add_size">Tambah</button></td></tr>' +
        '</tbody></table>'
    )
}

$(document).on('click', '#btn_add_size, .btn-save-size', function () {
    var isNew = this.id === 'btn_add_size'
    var row = $(this).closest('tr')

    postCallback('saveFittingSize', {
        id: isNew ? null : $(this).data('id'),
        fitting_id: fittingCurrent.id,
        size: isNew ? $('#new_size').val() : row.find('.size-value').val(),
        status: isNew ? 1 : row.find('.size-status').val()
    }, function (response) {
        swal.close()
        $('.message_error').html('')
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
        sub += '<th class="text-center"><small>Min</small></th><th class="text-center"><small>Tol</small></th><th class="text-center"><small>Max</small></th>'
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
        body += '<td class="text-right"><button type="button" class="btn btn-sm btn-success btn-save-specs">Simpan</button></td></tr>'
    })

    $('#fitting_specs').html(
        '<div class="table-responsive"><table class="table table-sm table-bordered fitting-spec-table"><thead>' +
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
        $('.message_error').html('')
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

function loadFittingLogs(fittingId) {
    getCallbackNoSwal('getFittingLogs', { fitting_id: fittingId }, function (response) {
        var rows = ''
        ;(response.data || []).forEach(function (log) {
            rows += '<tr>' +
                '<td><small>' + escapeHtml(log.created_at) + '</small></td>' +
                '<td>' + escapeHtml(log.target_label) + '</td>' +
                '<td><span class="badge badge-light">' + escapeHtml(log.action) + '</span></td>' +
                '<td>' + escapeHtml(log.field || '-') + '</td>' +
                '<td><s class="text-muted">' + escapeHtml(log.old_value === null ? '—' : log.old_value) + '</s> → <b>' +
                    escapeHtml(log.new_value === null ? '—' : log.new_value) + '</b></td>' +
                '<td>' + escapeHtml(log.user_relation ? log.user_relation.name : '-') + '</td>' +
                '</tr>'
        })

        $('#fitting_logs').html(
            '<table class="table table-sm"><thead><tr>' +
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
        var html = '<div class="alert alert-info py-2" style="font-size:13px">' +
            '<b>' + data.changed + '</b> baris akan diubah · ' +
            data.unchanged + ' sudah sama · ' +
            data.issues.length + ' bermasalah.</div>'

        if (data.issues.length) {
            html += '<div class="text-danger" style="font-size:12px"><b>Baris bermasalah:</b><ul class="pl-4 mb-0">'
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
            '<div class="alert alert-success py-2" style="font-size:13px">' +
            response.data.applied + ' baris tersimpan.</div>'
        )
        if (fittingCurrent) {
            loadFittingDetail(fittingCurrent.id)
        }
        loadFittingList()
    })
})
