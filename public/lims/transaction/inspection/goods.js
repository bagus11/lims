/**
 * Read the filter inputs at call time. This used to be a plain object built
 * once at script load, which froze the range to whatever the page opened with
 * -- changing the dates then pressing Filter had no effect at all.
 */
function goodsFilterData() {
    return {
        'from': $('#from').val(),
        'to': $('#to').val(),
        'office': $('#officeFilter').val(),
        'status': $('#statusFilter').val(),
    }
}
// Dropdown Office sebelumnya hanya berisi "All Office" dan tidak pernah diisi
// daftar kantor, sehingga terlihat ada tapi tak bisa dipakai.
getCallbackNoSwal('getLocation', null, function (response) {
    var options = '<option value="">* - All Office</option>'
    $.each(response.data, function (i, location) {
        options += '<option value="' + location.id + '">' + escapeHtml(location.name) + '</option>'
    })
    $('#officeFilter').html(options).trigger('change')
})
/**
 * Di layar transaksi mesin ditulis "no mesin - nama mesin"; nomor didahulukan
 * karena itu yang unik di master, sedangkan nama bisa kembar. Report hanya
 * mencetak nomornya saja.
 */
function machineLabel(machine) {
    if (!machine) return ''
    if (!machine.no_machine) return machine.name
    return machine.no_machine + ' - ' + machine.name
}
getCallback('getInspectionGoods',goodsFilterData(), function(response){
    swal.close()

    mappingTable(response.data)
})
$('#btnFilter').on('click', function(){
getCallback('getInspectionGoods',goodsFilterData(), function(response){
    swal.close()
    console.log(response.data)
    mappingTable(response.data)
})
})
$('#btn_add_header').on('click', function(){
    $('#location_id').val('')
    $('#machine_id').val('')

    getActiveItems('getLocation', null,'select_location','Location')
})
onChange('select_location','location_id');

$('#btn_save_header').on('click', function(){
    var data ={
        'location_id': $('#location_id').val(),
        'machine_id': $('#machine_id').val()
    }
    postCallback('addInspectionGoodsHeader', data, function(response){
        swal.close()
        toastr['success'](response.meta.message)
        $('#addInspectionHeader').modal('hide')
        getCallbackNoSwal('getInspectionGoods',goodsFilterData(), function(response){
            mappingTable(response.data)
        })
    })
})
// Add Sub Detail Inspection

        onChange('select_machine','machine_id');
        onChange('select_material', 'material')
        onChange('select_product', 'product')
        onChange('select_appearance_of_pipe', 'appearance_of_pipe')
        onChange('select_marking', 'marking')
        onChange('select_condition_pipe_of_cut', 'condition_pipe_of_cut')
        onChange('select_angle_pipe_of_spigot', 'angle_pipe_of_spigot')
        onChange('select_color_of_pipes', 'color_of_pipes')
        onChange('select_evaluation_spec', 'evaluation_spec')
        onChange('select_inspector', 'inspector')

// ===== Bell End / TS End =====
var betsProductMap = {}
// Shift & lock state dari modal Detail yang terakhir dibuka, dipakai untuk
// me-refresh #bets_list_container setelah update sukses tanpa tutup-buka modal.
var betsCurrentShift = null
var betsCurrentLocked = false
var BETS_FIELDS = ['p1_r1_1','p1_r1_2','p1_r1_3','p1_r2_1','p1_r2_2','p1_r2_3','p2_r1_1','p2_r1_2','p2_r1_3','p2_r2_1','p2_r2_2','p2_r2_3','p3_1','p3_2','p3_3']
var BETS_LABELS = {
    '1': { p1: 'Diameter (D)', p2: 'Exspansi (EXP)', p3: 'Panjang (E)' },
    '2': { p1: 'Diameter Depan (d.1)', p2: 'Diameter Belakang (d.2)', p3: 'Panjang (L)' },
}
// kolom master per type; [param][0] = min_, [param][1] = max_
var BETS_COLUMNS = {
    '1': { p1: 'be_d', p2: 'be_exp', p3: 'be_e' },
    '2': { p1: 'ts_d1', p2: 'ts_d2', p3: 'ts_l' },
}

function betsSpecOf(product, type, param) {
    // tipe 3 = Fitting: spec-nya bukan dari master_product, jadi bukan urusan sini
    if (!product || !type || !BETS_COLUMNS[type]) return null
    var col = BETS_COLUMNS[type][param]
    var min = parseFloat(String(product['min_' + col] || '').replace(',', '.'))
    var max = parseFloat(String(product['max_' + col] || '').replace(',', '.'))
    if (isNaN(min) || isNaN(max)) return null
    return { min: Math.min(min, max), max: Math.max(min, max) }
}

function refreshBetsSpecLabels() {
    var type = $('#bets_type').val()
    var labels = BETS_LABELS[type]
    var product = betsProductMap[$('#product').val()]
    ;['p1', 'p2', 'p3'].forEach(function (param) {
        $('.bets_param_label[data-param="' + param + '"]').text(labels ? labels[param] : '')
        var spec = betsSpecOf(product, type, param)
        $('#bets_spec_' + param).text(spec ? spec.min + ' - ' + spec.max : '-')
    })
    $('.bets_value').trigger('change') // re-evaluasi highlight
}

$('#bets_type').on('change', function () {
    var value = $(this).val()
    var isFitting = value === '3'
    var isBets = value !== '' && !isFitting
    var isPipe = value === ''

    $('#bets_fields').prop('hidden', !isBets)
    $('#fitting_fields').prop('hidden', !isFitting)
    // elemen khusus pipa disembunyikan saat mode BE/TS maupun Fitting;
    // validasi server tetap memisahkan jalurnya, ini murni tampilan
    $('#tabs-icons-text-2-tab').closest('li').toggle(isPipe)      // tab Dimension
    $('#select_appearance_of_pipe').closest('fieldset').toggle(isPipe) // fieldset Detail Inspection
    $('#manufacturing_code').closest('.col-4').toggle(isPipe)
    $('#manufacturing_code').closest('.col-4').prev('.col-2').toggle(isPipe)
    $('#time').closest('.col-4').toggle(isPipe)
    $('#time').closest('.col-4').prev('.col-2').toggle(isPipe)
    // Fitting tidak terikat produk pipa maupun mesin
    $('#select_product').closest('.col-4').toggle(!isFitting)
    $('#select_product').closest('.col-4').prev('.col-2').toggle(!isFitting)
    $('#select_machine').closest('.col-4').toggle(!isFitting)
    $('#select_machine').closest('.col-4').prev('.col-2').toggle(!isFitting)
    $('#length_of_pipe').closest('.col-4').toggle(!isFitting)
    $('#length_of_pipe').closest('.col-4').prev('.col-2').toggle(!isFitting)

    if (isFitting) {
        loadFittingOptions()
    }
    refreshBetsSpecLabels()
})
// PENTING: bind ke #select_product (select2), BUKAN hidden #product — helper
// onChange hanya .val() tanpa .trigger('change') sehingga event di hidden
// input tidak pernah terpancar. Handler onChange terdaftar lebih dulu, jadi
// saat handler ini jalan, #product sudah terisi.
$(document).on('change', '#select_product', refreshBetsSpecLabels)
$(document).on('change input', '.bets_value', function () {
    var param = $(this).data('param')
    var spec = betsSpecOf(betsProductMap[$('#product').val()], $('#bets_type').val(), param)
    var v = parseFloat($(this).val())
    var out = spec && !isNaN(v) && (v < spec.min || v > spec.max)
    $(this).css({ 'border-color': out ? '#dc3545' : '', 'color': out ? '#dc3545' : '' })
})
// ===== Bell End / TS End =====

// ===== Fitting =====
var fittingOptions = null
var fittingOptionMap = {}

/**
 * Daftar jenis fitting beserta simbol & ukurannya. Ditarik sekali lalu
 * dipakai ulang; spesifikasi master boleh kosong sehingga ukuran TIDAK
 * disaring berdasarkan kelengkapan spec.
 */
function loadFittingOptions() {
    if (fittingOptions) {
        return
    }
    getCallbackNoSwal('getFittingFormOptions', null, function (response) {
        fittingOptions = response.data || []
        fittingOptionMap = {}
        var html = '<option value="">- Pilih jenis fitting -</option>'
        fittingOptions.forEach(function (fitting) {
            fittingOptionMap[fitting.id] = fitting
            html += '<option value="' + fitting.id + '">' + escapeHtml(fitting.name) + '</option>'
        })
        $('#fitting_jenis').html(html)
        if ($('#fitting_jenis').hasClass('select2-hidden-accessible')) {
            $('#fitting_jenis').select2('destroy')
        }
        $('#fitting_jenis').select2({ width: '100%', dropdownParent: $('#addSubDetailInspection') })
        $('#fitting_ukuran').select2({ width: '100%', dropdownParent: $('#addSubDetailInspection') })
    })
}

$(document).on('change', '#fitting_jenis', function () {
    var fitting = fittingOptionMap[$(this).val()]
    var sizes = fitting ? (fitting.sizes_relation || []) : []

    var html = '<option value="">- Pilih ukuran -</option>'
    sizes.forEach(function (size) {
        html += '<option value="' + size.id + '">' + escapeHtml(size.size) + '</option>'
    })
    html += '<option value="__lain__">Ukuran lain (ketik sendiri)</option>'
    $('#fitting_ukuran').html(html).trigger('change')
    $('#fitting_ukuran_text').prop('hidden', true).val('')

    renderFittingMeasureGrid(fitting)
})

$(document).on('change', '#fitting_ukuran', function () {
    $('#fitting_ukuran_text').prop('hidden', $(this).val() !== '__lain__')
})

/**
 * Kolom pengukuran dibentuk dari simbol jenisnya; jumlah barisnya mengikuti
 * measurement_count di master (lembar QC memakai 5).
 */
function renderFittingMeasureGrid(fitting) {
    if (!fitting) {
        $('#fitting_measure_grid').html('<p class="text-muted" style="font-size:10px">Pilih jenis fitting dulu.</p>')
        return
    }

    var symbols = (fitting.symbols_relation || [])
    if (!symbols.length) {
        $('#fitting_measure_grid').html('<p class="text-danger" style="font-size:10px">Jenis ini belum punya simbol dimensi di Master Fitting.</p>')
        return
    }

    var count = parseInt(fitting.measurement_count) || 5
    var head = '<tr><th style="width:70px">Ke-</th>'
    symbols.forEach(function (symbol) {
        head += '<th class="text-center">' + escapeHtml(symbol.symbol) +
            (symbol.uom ? ' <small class="text-muted">(' + escapeHtml(symbol.uom) + ')</small>' : '') + '</th>'
    })
    head += '</tr>'

    var body = ''
    for (var i = 1; i <= count; i++) {
        body += '<tr><td>' + i + '</td>'
        symbols.forEach(function (symbol) {
            body += '<td><input type="number" step="any" class="form-control fitting_value" ' +
                'data-symbol-id="' + symbol.id + '" data-sample="' + i + '"></td>'
        })
        body += '</tr>'
    }

    $('#fitting_measure_grid').html(
        '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">' +
        '<thead class="thead-light">' + head + '</thead><tbody>' + body + '</tbody></table></div>'
    )
}

function fittingEntryPayload() {
    var values = []
    $('.fitting_value').each(function () {
        var raw = $(this).val()
        values.push({
            symbol_id: $(this).data('symbol-id'),
            sample_no: $(this).data('sample'),
            value: raw === '' ? null : raw
        })
    })

    var sizeChoice = $('#fitting_ukuran').val()

    return {
        detail_inspection_code_id: $('#detail_inspection_code_id').val(),
        fitting_id: $('#fitting_jenis').val(),
        size_id: sizeChoice && sizeChoice !== '__lain__' ? sizeChoice : null,
        size_text: sizeChoice === '__lain__' ? $('#fitting_ukuran_text').val() : null,
        qty: $('#fitting_qty').val(),
        standard: $('#fitting_standard').val(),
        no_pp: $('#fitting_no_pp').val(),
        customer: $('#fitting_customer').val(),
        inspector: $('#inspector').val(),
        time: $('#time').val(),
        remark: $('#fitting_remark').val(),
        values: values
    }
}

/**
 * Lampiran diunggah SETELAH entry tersimpan karena kuncinya memakai kode
 * entry yang baru terbit di server.
 */
function uploadFittingEntryAttachment(subDetailCode, done) {
    var file = $('#fitting_attachment_file')[0].files[0]
    if (!file) {
        done()
        return
    }

    var form = new FormData()
    form.append('owner_type', 'entry')
    form.append('owner_key', subDetailCode)
    form.append('kind', 'drawing')
    form.append('attachment', file)

    postAttachment('uploadFittingAttachment', form, true, function () {
        swal.close()
        $('#fitting_attachment_file').val('')
        done()
    })
}

        $('#btn_save_sub_detail').on('click', function(){
            if ($('#bets_type').val() === '3') {
                var fittingData = fittingEntryPayload()
                Swal.fire({
                    title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning',
                    showCancelButton: true, confirmButtonColor: '#3085d6', cancelButtonColor: '#d33', confirmButtonText: 'Ok',
                }).then((result) => {
                    if (result.isConfirmed) {
                        postCallback('addInspectionGoodsFitting', fittingData, function (response) {
                            swal.close()
                            uploadFittingEntryAttachment(response.data.inspection_sub_detail, function () {
                                toastr['success'](response.meta.message)
                                $('#addSubDetailInspection').modal('hide')
                                getCallbackNoSwal('getInspectionGoods', goodsFilterData(), function (response) {
                                    mappingTable(response.data)
                                })
                            })
                        })
                    }
                })
                return
            }
            if ($('#bets_type').val() !== '') {
                var betsData = {
                    'detail_inspection_code_id': $('#detail_inspection_code_id').val(),
                    'bets_type': $('#bets_type').val(),
                    'product': $('#product').val(),
                    'machine_id': $('#machine_id').val(),
                    'inspector': $('#inspector').val(),
                    'length_of_pipe': $('#length_of_pipe').val(),
                    'bets_remark': $('#bets_remark').val(),
                }
                BETS_FIELDS.forEach(function (f) { betsData[f] = $('#bets_' + f).val() })
                Swal.fire({
                    title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning',
                    showCancelButton: true, confirmButtonColor: '#3085d6', cancelButtonColor: '#d33', confirmButtonText: 'Ok',
                }).then((result) => {
                    if (result.isConfirmed) {
                        postCallback('addInspectionGoodsBets', betsData, function (response) {
                            swal.close()
                            toastr['success'](response.meta.message)
                            $('#addSubDetailInspection').modal('hide')
                            getCallbackNoSwal('getInspectionGoods', goodsFilterData(), function (response) {
                                mappingTable(response.data)
                            })
                        })
                    }
                })
                return
            }
            var data ={

            // Inspection Item
                'detail_inspection_code_id' : $('#detail_inspection_code_id').val(),
                'product' : $('#product').val(),
                'length_of_pipe' : $('#length_of_pipe').val(),
                'appearance_of_pipe' : $('#appearance_of_pipe').val(),
                'marking' : $('#marking').val(),
                'manufacturing_code':$('#manufacturing_code').val(),
                'condition_pipe_of_cut' : $('#condition_pipe_of_cut').val(),
                'angle_pipe_of_spigot' : $('#angle_pipe_of_spigot').val(),
                'color_of_pipes' : $('#color_of_pipes').val(),
                'evaluation_spec' : $('#evaluation_spec').val(),
                'manufacturing_code' : $('#manufacturing_code').val(),
                'material' : $('#material').val(),
                'tape_diameter' : $('#tape_diameter').val(),
                'machine_id' : $('#machine_id').val(),
                'time' : $('#time').val(),
                'add_remark' : $('#add_remark').val(),
                'inspector' : $('#inspector').val(),
            // Inspection Item

            // Wall Thickness Dimension
                'wt_1' : $('#wt_1').val(),
                'wt_2' : $('#wt_2').val(),
                'wt_3' : $('#wt_3').val(),
                'wt_4' : $('#wt_4').val(),
                'wt_5' : $('#wt_5').val(),
                'wt_6' : $('#wt_6').val(),
                'wt_7' : $('#wt_7').val(),
                'wt_8' : $('#wt_8').val(),
            // Wall Thickness Dimension
        }
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Ok"
          }).then((result) => {
            if (result.isConfirmed) {

                postCallback('addSubDetailInspectionGoods',data,function(response){
                    swal.close()
                    toastr['success'](response.meta.message)
                    $('#addSubDetailInspection').modal('hide')
                    getCallbackNoSwal('getInspectionGoods',goodsFilterData(), function(response){
                        swal.close()
                        mappingTable(response.data)
                    })
                })
            }
          });


    })
// Add Sub Detail Inspection

// Edit Sub Detail Inspection
    onChange('select_machine_edit','machine_id_edit');
    onChange('select_material_edit', 'material_edit')
    onChange('select_product_edit', 'product_edit')
    onChange('select_appearance_of_pipe_edit', 'appearance_of_pipe_edit')
    onChange('select_marking_edit', 'marking_edit')
    onChange('select_condition_pipe_of_cut_edit', 'condition_pipe_of_cut_edit')
    onChange('select_angle_pipe_of_spigot_edit', 'angle_pipe_of_spigot_edit')
    onChange('select_color_of_pipes_edit', 'color_of_pipes_edit')
    onChange('select_evaluation_spec_edit', 'evaluation_spec_edit')
    onChange('select_inspection_sub_detail_edit', 'inspection_sub_detail_edit')
    onChange('select_inspector_edit', 'inspector_edit')

    $('#select_inspection_sub_detail_edit').on('change', function(){
        var select_inspection_sub_detail_edit = $('#select_inspection_sub_detail_edit').val()
        var data ={
            'inspection_detail'    : $('#inspection_detail_edit').val(),
            'inspection_sub_detail'         : $('#select_inspection_sub_detail_edit').val()
        }
        getCallback('mappingInspectionProgress', data, function(response){
            swal.close()
            var responseData = response.data; // Use a different variable name to avoid conflicts
            $('#select_product_edit').val(response.detail.product_id)
            $('#select_product_edit').select2().trigger('change')
            $('#select_machine_edit').val(response.detail.machine_id)
            $('#select_machine_edit').select2().trigger('change')
            $('#select_material_edit').val(response.detail.material_id)
            $('#select_material_edit').select2().trigger('change')
            $('#select_inspector_edit').val(response.detail.inspector)
            $('#select_inspector_edit').select2().trigger('change')
            // Update the HTML content of the tab progress element
            $('#time_edit').val(response.detail.time)
            $('#machine_edit').val(machineLabel(response.detail.machine_relation))
            $('#product_edit').val(response.detail.product_id)
            $('#manufacturing_code_edit').val(response.detail.manufacturing_code)
            $('#length_of_pipe_edit').val(response.detail.length_of_pipe)
            $('#material_edit').val(response.detail.material_relation.id)
            $('#tape_diameter_edit').val(response.detail.tape_diameter)

            $('#select_appearance_of_pipe_edit').val(response.detail.appearance_of_pipe)
            $('#select_appearance_of_pipe_edit').select2().trigger('change')
            $('#appearance_of_pipe_edit').val(response.detail.appearance_of_pipe)

            $('#marking_edit').val(response.detail.marking)
            $('#select_marking_edit').val(response.detail.marking)
            $('#select_marking_edit').select2().trigger('change')

            $('#condition_pipe_of_cut_edit').val(response.detail.condition_pipe_of_cut)
            $('#select_condition_pipe_of_cut_edit').val(response.detail.condition_pipe_of_cut)
            $('#select_condition_pipe_of_cut_edit').select2().trigger('change')

            $('#angle_pipe_of_spigot_edit').val(response.detail.angle_pipe_of_spigot)
            $('#select_angle_pipe_of_spigot_edit').val(response.detail.angle_pipe_of_spigot)
            $('#select_angle_pipe_of_spigot_edit').select2().trigger('change')

            $('#color_of_pipes_edit').val(response.detail.color_of_pipes)
            $('#select_color_of_pipes_edit').val(response.detail.color_of_pipes)
            $('#select_color_of_pipes_edit').select2().trigger('change')

            mappingWT(response.wt, 'label_wt')
            $('#evaluation_spec_edit').val(response.detail.evaluation_spec)
            $('#select_evaluation_spec_edit').val(response.detail.evaluation_spec)
            $('#select_evaluation_spec_edit').select2().trigger('change')
        })
    })
    $('#btn_update_sub_detail').on('click', function(){
        var data ={
              // Inspection Item
            //   'detail_inspection_code_id_edit' : $('#detail_inspection_code_id_edit').val(),
              'product_edit' : $('#product_edit').val(),
              'length_of_pipe_edit' : $('#length_of_pipe_edit').val(),
              'appearance_of_pipe_edit' : $('#appearance_of_pipe_edit').val(),
              'marking_edit' : $('#marking_edit').val(),
              'condition_pipe_of_cut_edit' : $('#condition_pipe_of_cut_edit').val(),
              'angle_pipe_of_spigot_edit' : $('#angle_pipe_of_spigot_edit').val(),
              'color_of_pipes_edit' : $('#color_of_pipes_edit').val(),
              'evaluation_spec_edit' : $('#evaluation_spec_edit').val(),
              'manufacturing_code_edit' : $('#manufacturing_code_edit').val(),
              'material_edit' : $('#material_edit').val(),
              'tape_diameter_edit' : $('#tape_diameter_edit').val(),
              'machine_id_edit' : $('#machine_id_edit').val(),
              'inspection_detail_edit' : $('#inspection_detail_edit').val(),
              'inspection_sub_detail_edit': $('#inspection_sub_detail_edit').val(),
              'reason'                      : $('#reason').val(),
              'inspector_edit'                      : $('#inspector_edit').val(),
          // Inspection Item

          // Wall Thickness Dimension
            //   'wt_1_edit' : $('#wt_1_edit').val(),
            //   'wt_2_edit' : $('#wt_2_edit').val(),
            //   'wt_3_edit' : $('#wt_3_edit').val(),
            //   'wt_4_edit' : $('#wt_4_edit').val(),
            //   'wt_5_edit' : $('#wt_5_edit').val(),
            //   'wt_6_edit' : $('#wt_6_edit').val(),
            //   'wt_7_edit' : $('#wt_7_edit').val(),
              'wt_8_edit' : $('#wt_8_edit').val(),
          // Wall Thickness Dimension
        }
        $('.message_error').html('')
        postCallback('updateInspectionGoodSubDetail', data, function(response){
            swal.close()
            $('.message_error')
            $('#editSubDetailInspection').modal('hide')
            toastr['success'](response.meta.message)
            $('#reason').val('')
            getCallback('getInspectionGoods',goodsFilterData(), function(response){
                swal.close()
                mappingTable(response.data)
            })
        })
    })
// Edit Sub Detail Inspection

// Log Approval Hedaer
    $('#inspection_header_table').on('click', '.approval_header', function(){
        var inspection = $(this).data('inspection')
        var location = $(this).data('location')
        $('#approval_location').html(': ' + escapeHtml(location))
        $('#approval_inspection').html(': ' + escapeHtml(inspection))
    })
// Log Approval Hedaer

// Function
    function mappingTable(response){
        $('#inspection_header_table').DataTable().clear();
        $('#inspection_header_table').DataTable().destroy();
        var data = ''
        for(i =0 ; i < response.length; i ++){
            const dateTime = limsFormatDateTime(response[i].created_at)
            var status ='';
            var button_approval =''
            switch(response[i].status){
                case 0:
                        status = limsStatusBadge(0, { 0: 'New' })
                    break
                case 1:
                        status = limsStatusBadge(1)
                    break
                case 2:
                        status = limsStatusBadge(2)
                        button_approval  =`
                             <button class="approval_header btn btn-sm btn-primary"
                             data-locationid="${response[i].location_id}"
                             data-location="${escapeHtml(response[i].location_relation.name)}"
                             data-shift="${response[i].shift}"
                             title="Approval Log"
                             data-inspection="${escapeHtml(response[i].inspection_code)}"
                             data-toggle="modal"
                             data-target="#logApprovalHeaderModal">
                    <i class="fas fa-person-circle-check"></i>
                    </button>
                        `
                    break
                case 3:
                        status = limsStatusBadge(3)
                    break
                case 4:
                        status = limsStatusBadge(4)
                    break
                case '' :
                        status = limsStatusBadge(3)
                break

            }
            data += `<tr style="text-align: center;">

                            <td class='details-control'></td>
                            <td>${dateTime}</td>
                            <td class="inspection_code">${escapeHtml(response[i].inspection_code)}</td>
                            <td>${escapeHtml(response[i].location_relation.name)}</td>
                            <td>${status}</td>


                    </tr>
                    `;
        }
        $('#inspection_header_table > tbody:first').html(data);
        var table = $('#inspection_header_table').DataTable({
            scrollX  : true,
            scrollY: true,
            scrollCollapse : true,
            autoWidth:true,
            language: {
                paginate: {
                    previous: '<span class="prev-icon"><i class="ni ni-bold-left"></i></span>',
                    next: '<span class="next-icon"><i class="ni ni-bold-right"></i></span>'
                }
            }
        }).columns.adjust()
        $('#inspection_header_table tbody').off().on('click', 'td.details-control', function (e) {
        var tr = $(this).closest("tr");
        var row =   table.row( tr );
        if ( row.child.isShown() ) {
            // This row is already open - close it
            row.child.hide();
            tr.removeClass( 'shown' );
        }
        else {
            // Open this row
            detail_log(row.child,$(this).parents("tr").find('td.inspection_code').text()) ;
            tr.addClass( 'shown' );
        }
    } );
    }
    $(document).on('click','.mapping', function(e){
        $('#tab_progress').empty()
        var data ={
            'inspection_detail':  $(this).data('inspection')
        }
        var betsShift = $(this).data('inspection')
        var betsLocked = $(this).data('lock') == 1
        betsCurrentShift = betsShift
        betsCurrentLocked = betsLocked
        getCallbackNoSwal('getInspectionGoodsBets', { 'inspection_detail': betsShift }, function (r) {
            window.betsLogCache = r.logs
            renderBetsList(r.data, betsLocked)
            window.betsEntryCache = {}
            r.data.forEach(function (entry) { window.betsEntryCache[entry.inspection_sub_detail] = entry })
        })
        getCallbackNoSwal('getInspectionGoodsFittings', { 'inspection_detail': betsShift }, function (r) {
            window.fittingLogCache = r.logs
            window.fittingEntryCache = {}
            ;(r.data || []).forEach(function (entry) { window.fittingEntryCache[entry.inspection_sub_detail] = entry })
            renderFittingList(r.data || [], betsLocked)
        })
        getCallback('mappingInspectionProgress',data, function(response){
            swal.close()
            var progress_tab = ''; // Initialize the progress_tab variable
            var responseData = response.data; // Use a different variable name to avoid conflicts

            for (var i = 0; i < responseData.length; i++) {
                var is_active = (i === 0) ? 'active' : ''; // Set active class for the first tab
                progress_tab += `
                    <li class="nav-item">
                        <a style="font-size: 12px !important" class="nav-link mb-sm-3 mb-md-0 ${is_active} subdetailinspection"
                           id="${responseData[i].inspection_sub_detail}-tab"
                           data-toggle="tab"
                           href="#${responseData[i].inspection_sub_detail}"
                           data-subdetail="${responseData[i].inspection_sub_detail}"
                           role="tab"
                           aria-controls="${responseData[i].inspection_sub_detail}"
                           aria-selected="${is_active ? 'true' : 'false'}">
                            <i class="ni ni-sound-wave mr-2"></i>Inspection  ${i + 1}
                        </a>
                    </li>
                `;
            }

            // Update the HTML content of the tab progress element
            $('#tab_progress').html(progress_tab);
            $('#tab_progress').prop('hidden', false)

            // Shift yang hanya berisi entry Bell End / TS End tidak punya data
            // pipa; sembunyikan section pipa (General/Detail/Material/WT/Eval)
            // agar tidak menampilkan baris kosong.
            $('.js-pipe-section').toggle(response.detail != null)
            // Fieldset Approval hanya dipakai dari dashboard (inbox approver);
            // di halaman Goods containernya selalu hidden -> sembunyikan shell-nya.
            $('#ig_approval_container').closest('fieldset').toggle(!$('#ig_approval_container').prop('hidden'))

            if (response.detail) {
                $('#label_inspector').html(response.detail.inspector ? ': ' + escapeHtml(response.detail.inspector_relation.name) : ': ')

                $('#label_user_id').html(': ' + escapeHtml(response.detail.user_relation.name))
                $('#label_time').val(response.detail.time)
                $('#label_machine').html(': ' + escapeHtml(machineLabel(response.detail.machine_relation)))
                $('#label_product').html(': ' + escapeHtml(response.detail.product_relation.marking))
                $('#label_manufacturing_code').html(': ' + escapeHtml(response.detail.manufacturing_code))
                $('#label_length_of_pipe').html(': ' + escapeHtml(response.detail.length_of_pipe))
                $('#label_material').html(': ' + escapeHtml(response.detail.material_relation.name))
                $('#label_tape_diameter').html(': ' + escapeHtml(response.detail.tape_diameter))
                $('#label_tape_diameter').html(': ' + escapeHtml(response.detail.tape_diameter))
                $('#label_tape_diameter').html(': ' + escapeHtml(response.detail.tape_diameter))

                $('#label_appearance_of_pipe').html(': ' + escapeHtml(response.detail.appearance_of_pipe))
                $('#label_marking').html(': ' + escapeHtml(response.detail.marking))
                $('#label_condition_pipe_of_cut').html(': ' + escapeHtml(response.detail.condition_pipe_of_cut))
                $('#label_angle_pipe_of_spigot').html(': ' + escapeHtml(response.detail.angle_pipe_of_spigot))
                $('#label_color_of_pipes').html(': ' + escapeHtml(response.detail.color_of_pipes))
                mappingWT(response.wt,'label_wt')
                $('#label_evaluation_spec').html(': ' + escapeHtml(response.detail.evaluation_spec))
            } else {
                // Shift bets-only: tak ada progress pipa untuk shift ini,
                // kosongkan label-label pipa alih-alih mengakses relasi null.
                $('#label_inspector').html(': ')
                $('#label_user_id').html(': ')
                $('#label_time').val('')
                $('#label_machine').html(': ')
                $('#label_product').html(': ')
                $('#label_manufacturing_code').html(': ')
                $('#label_length_of_pipe').html(': ')
                $('#label_material').html(': ')
                $('#label_tape_diameter').html(': ')
                $('#label_appearance_of_pipe').html(': ')
                $('#label_marking').html(': ')
                $('#label_condition_pipe_of_cut').html(': ')
                $('#label_angle_pipe_of_spigot').html(': ')
                $('#label_color_of_pipes').html(': ')
                mappingWT([],'label_wt')
                $('#label_evaluation_spec').html(': ')
            }

        })
    });
    $(document).on('click','.add', function(e){

        var inspection = $(this).data('inspection')
        $('#detail_inspection_code_id').val(inspection)
        // form TAMBAH hanya memuat produk aktif supaya produk yang sudah
        // dipensiunkan tidak bisa dipakai lagi. Form UBAH di bawah sengaja
        // tetap memuat semuanya, kalau tidak entry lama yang produknya sudah
        // dinonaktifkan akan kehilangan pilihannya saat disunting.
        getCallbackNoSwal('getActiveMasterProduct',null, function(response){
            var data = ''
            var response= response.data
            $('#select_product').empty()
            $('#select_product').append('<option value="">Choose Product</option>')
            for(i = 0; i < response.length; i++){
                data +=`<option value="${response[i].id}"> ${response[i].marking}</option>`
                betsProductMap[response[i].id] = response[i]
            }
            $('#select_product').append(data)
        })
        getActiveItems('getActiveMaterial',null,'select_material','Material')
        getActiveItems('getActiveMachine',null,'select_machine','Machine')
        getActiveItems('getUser',null,'select_inspector','Inspector')
        $('#bets_type').val('').trigger('change')
        // kosongkan isian fitting supaya entry berikutnya tidak mewarisi isian lama
        $('#fitting_jenis').val('').trigger('change')
        $('#fitting_qty, #fitting_standard, #fitting_no_pp, #fitting_customer, #fitting_remark').val('')
        $('#fitting_ukuran_text').val('').prop('hidden', true)
        $('#fitting_attachment_file').val('')
        BETS_FIELDS.forEach(function (f) { $('#bets_' + f).val('').css({ 'border-color': '', 'color': '' }) })
        $('#bets_remark').val('')
    })
    getActiveItems('getUser',null,'select_inspector_edit','Inspector')
    $(document).on('click','.approval', function(e){
        var location = $(this).data('location');
        var detail = $(this).data('detail')
        var shift = $(this).data('shift');
        var location_id = $(this).data('locationid');

        $('#approval_shift').html(': ' + escapeHtml(shift))
        $('#approval_location').html(': ' + escapeHtml(location))
        var data  = {
            'location'  : location_id,
            'detail'    : detail,
            'shift'     : shift,
            'inspection_type':3,
        }
        getCallback('getApprovalList', data, function(response){
            swal.close()
            mappingApproval(response.data, response.history)
        })

    })
    $(document).on('click','.updateWT', function(e){
        var inspection = $(this).data('inspection');
        var data  = {
           'detail_inspection_code' : inspection
        }
        $('#update_detail_inspection_code').val(inspection)
        getCallback('getWallThickness', data, function(response){
            swal.close()
            $('#select_update_detail_inspection_code').empty()
            for(i =0; i < response.subdetail.length; i ++ ){
                $('#select_update_detail_inspection_code').append(`
                    <option value="${response.subdetail[i].inspection_sub_detail}">Inspection ${ i + 1} (${response.subdetail[i].inspection_sub_detail})</option>
                    `)
            }
            mappingWT(response.data,'wt_step')
        })

    })
    $(document).on('click','.lock', function(e){
        Swal.fire({
          title: "Are you sure?",
          text: "You won't be able to revert this!",
          icon: "warning",
          showCancelButton: true,
          confirmButtonColor: "#3085d6",
          cancelButtonColor: "#d33",
          confirmButtonText: "Yes, lock it!"
        }).then((result) => {
          if (result.isConfirmed) {
            var detail = $(this).data('detail')
            var data ={
                'detail_inspection_code' : detail
            }
            postCallback('lockInspectionGoods',data,function(response){
                swal.close()
                Swal.fire({
                  title: "locked!",
                  text: response.meta.message,
                  icon: "success"
                });
                // Refresh harus di dalam callback; di luar, ia berjalan paralel
                // dengan POST lock sehingga tabel sering menampilkan status lama.
                getCallbackNoSwal('getInspectionGoods',goodsFilterData(), function(response){
                    mappingTable(response.data)
                })
            })
          }
        });
    })
    getCallbackNoSwal('getMasterProduct',null, function(response){
        var data = ''
        var response= response.data
        $('#select_product_edit').empty()
        $('#select_product_edit').append('<option value="">Choose Product</option>')
        for(i = 0; i < response.length; i++){
            data +=`<option value="${response[i].id}"> ${response[i].marking}</option>`
        }
        $('#select_product_edit').append(data)
    })
    getActiveItems('getActiveMaterial',null,'select_material_edit','Material')
    getActiveItems('getActiveMachine',null,'select_machine_edit','Machine')

    $(document).on('click','.edit', function(e){
        var inspection = $(this).data('inspection')

        $('#inspection_detail_edit').val(inspection)
        var data ={
            'inspection_detail' : inspection
        }
        getCallbackNoSwal('getInspectionGoodSubDetailItem',data, function(response){
            var data = ''
            var response= response.data
            $('#inspection_sub_detail_edit').val(response[0].inspection_sub_detail)
            $('#select_inspection_sub_detail_edit').empty()
            for(i = 0; i < response.length; i++){
                data +=`<option value="${response[i].inspection_sub_detail}"> ${response[i].inspection_sub_detail}</option>`
            }
            $('#select_inspection_sub_detail_edit').append(data)
        })
        getCallback('mappingInspectionProgress',data, function(response){
            swal.close()
            var responseData = response.data; // Use a different variable name to avoid conflicts
            $('#select_inspector_edit').val(response.detail.inspector)
            $('#select_inspector_edit').select2().trigger('change')
            $('#select_product_edit').val(response.detail.product_id)
            $('#select_product_edit').select2().trigger('change')
            $('#select_machine_edit').val(response.detail.machine_id)
            $('#select_machine_edit').select2().trigger('change')
            $('#select_material_edit').val(response.detail.material_id)
            $('#select_material_edit').select2().trigger('change')
            // Update the HTML content of the tab progress element
            $('#time_edit').val(response.detail.time)
            $('#machine_edit').val(machineLabel(response.detail.machine_relation))
            $('#product_edit').val(response.detail.product_id)
            $('#manufacturing_code_edit').val(response.detail.manufacturing_code)
            $('#length_of_pipe_edit').val(response.detail.length_of_pipe)
            $('#material_edit').val(response.detail.material_relation.id)
            $('#tape_diameter_edit').val(response.detail.tape_diameter)

            $('#select_appearance_of_pipe_edit').val(response.detail.appearance_of_pipe)
            $('#select_appearance_of_pipe_edit').select2().trigger('change')
            $('#appearance_of_pipe_edit').val(response.detail.appearance_of_pipe)

            $('#marking_edit').val(response.detail.marking)
            $('#select_marking_edit').val(response.detail.marking)
            $('#select_marking_edit').select2().trigger('change')

            $('#condition_pipe_of_cut_edit').val(response.detail.condition_pipe_of_cut)
            $('#select_condition_pipe_of_cut_edit').val(response.detail.condition_pipe_of_cut)
            $('#select_condition_pipe_of_cut_edit').select2().trigger('change')

            $('#angle_pipe_of_spigot_edit').val(response.detail.angle_pipe_of_spigot)
            $('#select_angle_pipe_of_spigot_edit').val(response.detail.angle_pipe_of_spigot)
            $('#select_angle_pipe_of_spigot_edit').select2().trigger('change')

            $('#color_of_pipes_edit').val(response.detail.color_of_pipes)
            $('#select_color_of_pipes_edit').val(response.detail.color_of_pipes)
            $('#select_color_of_pipes_edit').select2().trigger('change')

            mappingWT(response.wt,'label_wt')

            $('#evaluation_spec_edit').val(response.detail.evaluation_spec)
            $('#select_evaluation_spec_edit').val(response.detail.evaluation_spec)
            $('#select_evaluation_spec_edit').select2().trigger('change')
        })
    });

    $(document).on('click','.subdetailinspection', function(e){
        var subdetail = $(this).data('subdetail')
       mapping_progress(subdetail)
    })
    $(document).on('click','.export_progress', function(e){
        var detail = $(this).data('detail')
        $('#export_code').val(detail)
        // Simpan jenis isi shift supaya PDF/Excel otomatis memilih report yang
        // benar (pipa atau Bell End / TS End) tanpa opsi terpisah.
        $('#export_code').data('haspipe', $(this).data('haspipe') == 1)
        $('#export_code').data('hasbets', $(this).data('hasbets') == 1)
        $('#export_code').data('hasfitting', $(this).data('hasfitting') == 1)
    })
    $('#btn_export_progress').on('click', function(){
        var type        =  $('#select_report').val()
        var detail_code        =  $('#export_code').val().replaceAll("/","_");
        var hasPipe = $('#export_code').data('haspipe')
        var hasBets = $('#export_code').data('hasbets')
        var hasFitting = $('#export_code').data('hasfitting')
        // Shift berisi satu jenis entry saja memakai lembar laporannya
        // sendiri; shift campur tetap memakai laporan pipa.
        var fittingMode = hasFitting && !hasPipe && !hasBets
        var betsMode = hasBets && !hasPipe && !hasFitting
        if (type == 1) {
            if (fittingMode) {
                window.open(`exportInspectionGoodFitting/${detail_code}`, '_blank');
            } else {
                window.open((betsMode ? `exportInspectionGoodBets/${detail_code}` : `exportInspectionGoodProgress/${detail_code}`), '_blank');
            }
        } else if (type == 2) {
            if (fittingMode) {
                window.open(`exportInspectionGoodFittingExcel/${detail_code}`, '_blank');
                return
            }
            window.open((betsMode ? `exportInspectionGoodBetsExcel/${detail_code}` : `exportInspectionGoodProgressExcel/${detail_code}`), '_blank');
        } else {
            toastr['warning']('Pilih tipe file dulu')
        }
    })
    $(document).on('click','.history', function(e){
        var inspection = $(this).data('inspection')
        var data ={
            'inspection_detail' : inspection
        }
        $('#select_history_subdetail').empty()
        getCallbackNoSwal('getInspectionGoodSubDetailItem',data, function(response){
            var data =''
            // var response = response.data

            for(i = 0; i < response.data.length; i++){
                data +=`<option value="${response.data[i].inspection_sub_detail}"> ${response.data[i].inspection_sub_detail}</option>`
            }
            $('#select_history_subdetail').append(data)

            mappingHistory(response.history,response.history_wt)
        })
    })
    $('#select_history_subdetail').on('change', function(){
        var inspection_sub_detail = $('#select_history_subdetail').val()
        var data ={
            'inspection_sub_detail' :inspection_sub_detail
        }
        getCallbackNoSwal('getInspectionGoodSubDetailItem',data, function(response){
            mappingHistory(response.history,response.history_wt)

        })
    })
    function detail_log( callback, inspection_code){
      var data ={
        'inspection_code' : inspection_code
      };
      getCallbackNoSwal('getInspectionGoodShift',data,function(response){
        if(response){
            response = response.data
            let row = '';
            for(let i = 0; i < response.length; i++){
                $(document).ready(function()
                {
                    $('.table_detail').DataTable
                    ({
                        "destroy": true,
                        "autoWidth" : false,
                        "searching": false,
                        "aaSorting" : false,
                        "paging":   false,
                        "scrollX":true
                    }).columns.adjust()
                });
                $('.table_detail tbody').append(``);
                var lock_button =''
                var add_button = response[i].lock == 1 ?'' : ` <button title="Add Progress" class="add btn btn-sm btn-success mr-2" data-inspection ="${escapeHtml(response[i].detail_inspection_code)}" data-toggle="modal" data-target="#addSubDetailInspection">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>`
                var edit_button = response[i].length == 1 && response[i].lock == 0 ? ` <button title="Edit Progress" class="edit btn btn-sm btn-warning mr-2" data-inspection ="${escapeHtml(response[i].detail_inspection_code)}" data-toggle="modal" data-target="#editSubDetailInspection">
                                        <i class="fa-solid fa-edit"></i>
                                    </button>`:''
                var detail_button = response[i].length == 1? `  <button class="mapping btn btn-sm btn-info mr-2" title="Detail" data-inspection ="${escapeHtml(response[i].detail_inspection_code)}" data-lock="${response[i].lock}" data-toggle="modal" data-target="#detailSubDetailInspection">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>`:''
                var  button_log   = response[i].length == 1 ?`<button class="history btn btn-sm btn-secondary" title="History Progress" data-inspection ="${escapeHtml(response[i].detail_inspection_code)}" data-toggle="modal" data-target="#historyProgressModal">
                   <i class="fa-solid fa-clock-rotate-left"></i>
                </button>
                ` : ''


                if((response[i].subdetail_relation.length > 0 || response[i].bets_relation_count > 0) && response[i].lock == 0 ){
                    lock_button = `<button title="Lock Progress" class="lock btn btn-sm btn-danger" data-detail="${escapeHtml(response[i].detail_inspection_code)}">
                    <i class="fas fa-lock"></i>
                    </button>
                    `
                }
                var btn_approval = response[i].lock == 0 ? '': `
                <button class="approval btn btn-sm btn-primary" data-locationid="${escapeHtml(response[i].header_relation.location_id)}" data-shift="${response[i].shift}" data-location="${escapeHtml(response[i].header_relation.location_relation.name)}" title="Approval Log" data-detail="${escapeHtml(response[i].detail_inspection_code)}" data-toggle="modal" data-target="#logApprovalModal">
                    <i class="fas fa-person-circle-check"></i>
                    </button>
                `
                var btn_report = response[i].lock == 0 ? '': `
                <button class="export_progress btn btn-sm btn-success" data-detail="${escapeHtml(response[i].detail_inspection_code)}" data-haspipe="${response[i].subdetail_relation.length > 0 ? 1 : 0}" data-hasbets="${response[i].bets_relation_count > 0 ? 1 : 0}" data-hasfitting="${response[i].fitting_relation_count > 0 ? 1 : 0}" data-toggle="modal" title="Export Progress" data-target="#reportProgressModal">
                  <i class="fa-solid fa-print"></i>
                    </button>
                `
                var btn_udpate_wt = response[i].length == 1 && response[i].lock== 0 ? `<button class="updateWT btn btn-sm btn-dark" title="Update Wall Thickness" data-inspection ="${escapeHtml(response[i].detail_inspection_code)}" data-toggle="modal" data-target="#updateWallThicknessModal">
                       <i class="fa-solid fa-file-word"></i>
                    </button>
                    ` : ''
                var status =''
                switch(response[i].status){
                    case 0:
                            status = 'Incomplete'
                        break
                    case 1:
                            status = 'Approval Progress'
                        break
                    case 2:
                            status = 'Complete'
                        break
                    case 3:
                            status = 'Approval Progress'
                        break
                }

                    row += `<tr class="table-light" style="width:100% !important">
                                <td style="text-align:center">${escapeHtml(response[i].detail_inspection_code)}</td>
                                <td style="text-align:center">${response[i].shift}</td>
                                <td style="text-align:center">${status}</td>
                                <td style="text-align:left">
                                    ${add_button}
                                    ${btn_udpate_wt}
                                    ${edit_button}
                                    ${detail_button}
                                    ${button_log}
                                    ${lock_button}
                                    ${btn_approval}
                                    ${btn_report}
                                </td>
                            </tr>`;

            }
            callback($(`
              <table class="table_detail table-bordered" style="width:100% !important">
                <thead>
                    <tr>
                        <th style="text-align:center">Detail Code</th>
                        <th style="text-align:center">Shift</th>
                        <th style="text-align:center">Status</th>
                        <th style="text-align:center">Action</th>
                    </tr>
                </thead>
              <tbody class="table-bordered">${row}</tbody>
            </table>`)).show();

        }else{
            toastr["error"]('Data tidak ada')
            $('#loading').hide();
        }
      })

    }
    function mapping_progress(subdetail){
        var data ={
            'inspection_sub_detail': subdetail
        }
        getCallback('detailInspectionProgress',data, function(response){
            swal.close()

            $('#label_inspector').html(response.detail.inspector_relation !== null ? ': ' + escapeHtml(response.detail.inspector_relation.name) : ': ')
            $('#label_user_id').html(': ' + escapeHtml(response.detail.user_relation.name))
            $('#label_time').val(response.detail.time)
            $('#label_machine').html(': ' + escapeHtml(machineLabel(response.detail.machine_relation)))
            $('#label_product').html(': ' + escapeHtml(response.detail.product_relation.marking))
            $('#label_manufacturing_code').html(': ' + escapeHtml(response.detail.manufacturing_code))
            $('#label_length_of_pipe').html(': ' + escapeHtml(response.detail.length_of_pipe))
            $('#label_material').html(': ' + escapeHtml(response.detail.material_relation.name))
            $('#label_tape_diameter').html(': ' + escapeHtml(response.detail.tape_diameter))

            $('#label_appearance_of_pipe').html(': ' + escapeHtml(response.detail.appearance_of_pipe))
            $('#label_marking').html(': ' + escapeHtml(response.detail.marking))
            $('#label_condition_pipe_of_cut').html(': ' + escapeHtml(response.detail.condition_pipe_of_cut))
            $('#label_angle_pipe_of_spigot').html(': ' + escapeHtml(response.detail.angle_pipe_of_spigot))
            $('#label_color_of_pipes').html(': ' + escapeHtml(response.detail.color_of_pipes))
            $('#label_wt_1').val(response.wt.wt_1)
            $('#label_wt_2').val(response.wt.wt_2)
            $('#label_wt_3').val(response.wt.wt_3)
            $('#label_wt_4').val(response.wt.wt_4)
            $('#label_wt_5').val(response.wt.wt_5)
            $('#label_wt_6').val(response.wt.wt_6)
            $('#label_wt_7').val(response.wt.wt_7)
            $('#label_wt_8').val(response.wt.wt_8)
            $('#label_evaluation_spec').html(': ' + escapeHtml(response.detail.evaluation_spec))

        })
    }
    function mappingApproval(response, history) {
        var data = '';
        $('#history_approval_container').empty();

        for (i = 0; i < response.length; i++) {
            var remark = '';
            var date = '';
            var time = '';
            var info = `<button class="btn btn-sm ml-2 btn-dark btn-small"><i class="fa-solid fa-question fa-2xs"></i></button>`;
            if (history[i]) {
                if (history[i].status != 0) {
                    date = limsFormatDateTime(history[i].updated_at)
                }
                switch (history[i].status) {
                    case 0:
                        info = `<button class="btn btn-sm ml-2 btn-info btn-small"><i class="fa-solid fa-hourglass-start fa-2xs"></i></button>`;
                        break;
                    case 1:
                        info = `<button class="btn btn-sm ml-2 btn-success btn-small"><i class="fas fa-check fa-2xs"></i></button>`;
                        break;
                }
            }
            remark = history[i] != null ? history[i].remark : '...still waiting for approval';

            data += `
                <div class="list-group list-group-flush p-0">
                    <div class="list-group-item list-group-item-action">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <img alt="Image placeholder" src="../../assets/img/theme/team-1.jpg" class="avatar rounded-circle">
                            </div>
                            <div class="col ml--2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <h5 class="mb-0" style="font-size:12px !important">${escapeHtml(response[i].user_relation.name)}</h5>
                                        ${info}
                                    </div>
                                    <div class="text-right text-muted">
                                        <small style="font-size:9px !important">${date}</small>
                                    </div>
                                </div>
                                <p style="font-size:10px !important" class="text-sm mb-0">${escapeHtml(remark)}</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        $('#history_approval_container').html(data);
    }
    function mappingHistory(history, wt) {
        var data = '';
        $('#history_table').DataTable().clear();
        $('#history_table').DataTable().destroy();

        for (var i = 0; i < history.length; i++) {
            const dateTime = limsFormatDateTime(history[i].created_at);

            var creatorStyle = '';
            var machineStyle = '';
            var productStyle = '';
            var manufacturingCodeStyle = '';
            var lengthOfPipeStyle = '';
            var appearanceOfPipeStyle = '';
            var markingStyle = '';
            var conditionPipeOfCutStyle = '';
            var anglePipeOfSpigotStyle = '';
            var colorOfPipesStyle = '';
            var materialStyle = '';
            var tapeDiameterStyle = '';
            var evaluationSpecStyle = '';
            var inspectorStyle = '';
            var remarkStyle = '';

            if (i < history.length - 1) {
                if (history[i].creator_relation.name !== history[i + 1].creator_relation.name) creatorStyle = 'color:red !important;';
                if (history[i].machine_relation.name !== history[i + 1].machine_relation.name) machineStyle = 'color:red !important;';
                if (history[i].product_relation.marking !== history[i + 1].product_relation.marking) productStyle = 'color:red !important;';
                if (history[i].manufacturing_code !== history[i + 1].manufacturing_code) manufacturingCodeStyle = 'color:red !important;';
                if (history[i].length_of_pipe !== history[i + 1].length_of_pipe) lengthOfPipeStyle = 'color:red !important;';
                if (history[i].appearance_of_pipe !== history[i + 1].appearance_of_pipe) appearanceOfPipeStyle = 'color:red !important;';
                if (history[i].marking !== history[i + 1].marking) markingStyle = 'color:red !important;';
                if (history[i].condition_pipe_of_cut !== history[i + 1].condition_pipe_of_cut) conditionPipeOfCutStyle = 'color:red !important;';
                if (history[i].angle_pipe_of_spigot !== history[i + 1].angle_pipe_of_spigot) anglePipeOfSpigotStyle = 'color:red !important;';
                if (history[i].color_of_pipes !== history[i + 1].color_of_pipes) colorOfPipesStyle = 'color:red !important;';
                if (history[i].material_relation.name !== history[i + 1].material_relation.name) materialStyle = 'color:red !important;';
                if (history[i].tape_diameter !== history[i + 1].tape_diameter) tapeDiameterStyle = 'color:red !important;';
                if (history[i].evaluation_spec !== history[i + 1].evaluation_spec) evaluationSpecStyle = 'color:red !important;';
                if (history[i].remark !== history[i + 1].remark) remarkStyle = 'color:red !important;';
                if (history[i].inspector !== history[i + 1].inspector) inspectorStyle = 'color:red !important;';
            }
            data += `
                <tr>
                    <td style="width:10%;text-align:center">${dateTime}</td>
                    <td style="width:10%;${creatorStyle}">${escapeHtml(history[i].creator_relation.name)}</td>
                    <td style="width:10%;${inspectorStyle}">${escapeHtml(history[i].inspector_relation.name)}</td>
                    <td style="width:10%;${machineStyle}">${escapeHtml(machineLabel(history[i].machine_relation))}</td>
                    <td style="width:10%;${productStyle}">${escapeHtml(history[i].product_relation.marking)}</td>
                    <td style="width:10%;${manufacturingCodeStyle}">${escapeHtml(history[i].manufacturing_code)}</td>
                    <td style="text-align:center;${lengthOfPipeStyle}">${escapeHtml(history[i].length_of_pipe)}</td>
                    <td style="text-align:center;${appearanceOfPipeStyle}">${escapeHtml(history[i].appearance_of_pipe)}</td>
                    <td style="text-align:center;${markingStyle}">${escapeHtml(history[i].marking)}</td>
                    <td style="text-align:center;${conditionPipeOfCutStyle}">${escapeHtml(history[i].condition_pipe_of_cut)}</td>
                    <td style="text-align:center;${anglePipeOfSpigotStyle}">${escapeHtml(history[i].angle_pipe_of_spigot)}</td>
                    <td style="text-align:center;${colorOfPipesStyle}">${escapeHtml(history[i].color_of_pipes)}</td>
                    <td style="text-align:left;width:10%;${materialStyle}">${escapeHtml(history[i].material_relation.name)}</td>
                    <td style="text-align:center;${tapeDiameterStyle}">${escapeHtml(history[i].tape_diameter)}</td>

                    <td style="text-align:center;${evaluationSpecStyle}">${escapeHtml(history[i].evaluation_spec)}</td>
                    <td style="width:20%;">${escapeHtml(history[i].remark)}</td>
                </tr>
            `;
        }

        $('#history_table > tbody:first').html(data);
        $('#history_table').DataTable({
            scrollX: true,
            autoWidth: false,
            order: [[0, 'desc']],
            language: {
                paginate: {
                    previous: '<span class="prev-icon"><i class="fa-solid fa-arrow-left"></i></span>',
                    next: '<span class="next-icon"><i class="fa-solid fa-arrow-right"></i></span>'
                }
            }
        }).columns.adjust();
    }
    // Satu sel titik ukur; merah bila di luar spesifikasi, abu-abu bila kosong.
    function betsPointCell(value, out) {
        var base = 'text-align:center;padding:6px 8px;border:1px solid #e2e8f0;'
        if (value === null || value === undefined || value === '') {
            return '<td style="' + base + 'color:#94a3b8">–</td>'
        }
        if (out) {
            return '<td style="' + base + 'color:#dc3545;font-weight:600;background:#fdeaec">' + escapeHtml(value) + '</td>'
        }
        return '<td style="' + base + '">' + escapeHtml(value) + '</td>'
    }

    // Status satu parameter dari seluruh titik ukurnya.
    function betsParamStatus(entry, param, fields) {
        var min = parseFloat(entry[param + '_min']), max = parseFloat(entry[param + '_max'])
        if (isNaN(min) || isNaN(max)) return { label: 'Tanpa spesifikasi', style: 'color:#94a3b8' }
        var filled = false, out = false
        fields.forEach(function (f) {
            var v = entry[f]
            if (v === null || v === undefined || v === '') return
            filled = true
            if (parseFloat(v) < min || parseFloat(v) > max) out = true
        })
        if (!filled) return { label: 'Belum diisi', style: 'color:#94a3b8' }
        return out
            ? { label: 'Di luar spesifikasi', style: 'color:#dc3545;font-weight:600' }
            : { label: 'Sesuai', style: 'color:#16a34a;font-weight:600' }
    }

    /**
     * Daftar entry fitting pada satu shift. Nilai di luar spesifikasi ditandai
     * merah; simbol yang spec-nya belum diisi di master tidak pernah ditandai
     * dan batasnya tertulis "belum diatur".
     */
    function renderFittingList(entries, shiftLocked) {
        $('#fitting_list_container').closest('fieldset').toggle(entries.length > 0)
        if (!entries.length) {
            $('#fitting_list_container').html('<p class="text-muted" style="font-size:11px">Belum ada entry fitting pada shift ini.</p>')
            return
        }

        var cell = 'padding:5px 8px;border:1px solid #e2e8f0;font-size:11px;'
        var html = ''

        entries.forEach(function (entry) {
            var editBtn = shiftLocked ? '' : '<button class="edit_fitting btn btn-sm btn-warning" style="float:right" data-subdetail="' + escapeHtml(entry.inspection_sub_detail) + '"><i class="fa-solid fa-pen mr-1"></i>Ubah</button>'

            html += '<div style="border:1px solid #e2e8f0;border-radius:12px;padding:14px;margin-bottom:14px;background:#fff">'
            html += editBtn
            html += '<div style="margin-bottom:10px">'
                + '<span style="display:inline-block;background:#0f766e;color:#fff;border-radius:6px;padding:2px 9px;font-size:11px;font-weight:600">Fitting</span> '
                + '<span style="font-weight:600;font-size:13px;color:#0f172a">' + escapeHtml(entry.jenis) + (entry.size ? ' · ' + escapeHtml(entry.size) : '') + '</span>'
                + '<div style="color:#64748b;font-size:11px;margin-top:5px;line-height:1.6">'
                + 'Jumlah: ' + escapeHtml(entry.qty || '-')
                + ' &nbsp;·&nbsp; Standard: ' + escapeHtml(entry.standard || '-')
                + ' &nbsp;·&nbsp; No. PP: ' + escapeHtml(entry.no_pp || '-')
                + ' &nbsp;·&nbsp; Customer: ' + escapeHtml(entry.customer || '-')
                + '<br>Inspektur: ' + escapeHtml(entry.inspector || '-')
                + ' &nbsp;·&nbsp; Jam: ' + escapeHtml(entry.time || '-')
                + ' &nbsp;·&nbsp; Kode: ' + escapeHtml(entry.inspection_sub_detail)
                + '</div></div>'

            var symbols = entry.symbols || []
            var sampleCount = symbols.length ? symbols[0].samples.length : 0

            html += '<div style="overflow-x:auto"><table style="border-collapse:collapse;width:100%">'
            html += '<tr><th style="' + cell + 'background:#f8fafc;text-align:left">Ke-</th>'
            symbols.forEach(function (symbol) {
                html += '<th style="' + cell + 'background:#f8fafc;text-align:center">' + escapeHtml(symbol.symbol) +
                    (symbol.uom ? ' <span style="color:#94a3b8">(' + escapeHtml(symbol.uom) + ')</span>' : '') + '</th>'
            })
            html += '</tr>'

            html += '<tr><td style="' + cell + 'color:#64748b">Spec</td>'
            symbols.forEach(function (symbol) {
                var spec = (symbol.min !== null && symbol.max !== null)
                    ? (symbol.min + ' - ' + symbol.max)
                    : '<span style="color:#94a3b8">belum diatur</span>'
                html += '<td style="' + cell + 'text-align:center;color:#64748b">' + spec + '</td>'
            })
            html += '</tr>'

            for (var i = 0; i < sampleCount; i++) {
                html += '<tr><td style="' + cell + '">' + (i + 1) + '</td>'
                symbols.forEach(function (symbol) {
                    var sample = symbol.samples[i] || {}
                    var value = (sample.value === null || sample.value === undefined) ? '-' : sample.value
                    var style = cell + 'text-align:center;' + (sample.out_of_spec ? 'color:#dc2626;font-weight:700;background:#fef2f2;' : '')
                    html += '<td style="' + style + '">' + escapeHtml(String(value)) + '</td>'
                })
                html += '</tr>'
            }
            html += '</table></div>'

            if (entry.remark) {
                html += '<div style="color:#64748b;font-size:11px;margin-top:8px">Keterangan: ' + escapeHtml(entry.remark) + '</div>'
            }

            var attachments = entry.attachments || []
            if (attachments.length) {
                html += '<div style="margin-top:10px"><div style="color:#64748b;font-size:11px;margin-bottom:5px">Lampiran gambar</div>'
                attachments.forEach(function (file) {
                    html += '<a href="showFittingAttachment/' + file.id + '" target="_blank" style="display:inline-block;margin-right:8px">' +
                        '<img src="showFittingAttachment/' + file.id + '" alt="' + escapeHtml(file.file_name) + '" ' +
                        'style="height:70px;border:1px solid #e2e8f0;border-radius:8px"></a>'
                })
                html += '</div>'
            }

            html += '</div>'
        })

        $('#fitting_list_container').html(html)
    }

    /* ---------- ubah entry fitting ---------- */

    $(document).on('click', '.edit_fitting', function () {
        var entry = (window.fittingEntryCache || {})[$(this).data('subdetail')]
        if (!entry) {
            toastr['error']('Data entry tidak ditemukan, muat ulang halaman.')
            return
        }

        $('.message_error').html('')
        $('#edit_fitting_sub_detail').val(entry.inspection_sub_detail)
        $('#edit_fitting_title').text(entry.jenis + (entry.size ? ' · ' + entry.size : '') + ' — ' + entry.inspection_sub_detail)
        $('#edit_fitting_qty').val(entry.qty || '')
        $('#edit_fitting_standard').val(entry.standard || '')
        $('#edit_fitting_no_pp').val(entry.no_pp || '')
        $('#edit_fitting_customer').val(entry.customer || '')
        $('#edit_fitting_remark').val(entry.remark || '')
        $('#edit_fitting_time').val(entry.time || '')
        $('#edit_fitting_reason').val('')

        // Daftar inspector ditarik sendiri, JANGAN disalin dari form Tambah:
        // isinya baru terisi kalau form itu pernah dibuka, sehingga alur
        // Detail -> Ubah mengirim inspector kosong dan ditolak server.
        getActiveItems('getUser', null, 'edit_fitting_inspector', 'Inspector')
        // getActiveItems mengisi secara asinkron; pilih nilainya setelah tiba
        setTimeout(function () {
            $('#edit_fitting_inspector').val(entry.inspector_id)
        }, 600)

        var symbols = entry.symbols || []
        var sampleCount = symbols.length ? symbols[0].samples.length : 0
        var head = '<tr><th style="width:70px">Ke-</th>'
        symbols.forEach(function (symbol) {
            head += '<th class="text-center">' + escapeHtml(symbol.symbol) +
                (symbol.uom ? ' <small class="text-muted">(' + escapeHtml(symbol.uom) + ')</small>' : '') + '</th>'
        })
        head += '</tr>'

        var body = ''
        for (var i = 0; i < sampleCount; i++) {
            body += '<tr><td>' + (i + 1) + '</td>'
            symbols.forEach(function (symbol) {
                var sample = symbol.samples[i] || {}
                var value = (sample.value === null || sample.value === undefined) ? '' : sample.value
                body += '<td><input type="number" step="any" class="form-control edit_fitting_value" ' +
                    'data-symbol-id="' + symbol.symbol_id + '" data-sample="' + (i + 1) + '" value="' + escapeHtml(String(value)) + '"></td>'
            })
            body += '</tr>'
        }

        $('#edit_fitting_grid').html(
            '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">' +
            '<thead class="thead-light">' + head + '</thead><tbody>' + body + '</tbody></table></div>'
        )

        var logs = (window.fittingLogCache || {})[entry.inspection_sub_detail] || []
        var history = ''
        logs.forEach(function (log) {
            history += '<div style="border-bottom:1px solid #eef2f7;padding:6px 0;font-size:11px">' +
                '<b>' + escapeHtml(log.reason) + '</b>' +
                '<span class="text-muted"> — ' + escapeHtml(log.creator_relation ? log.creator_relation.name : '-') +
                ' · ' + escapeHtml(log.created_at) + '</span></div>'
        })
        $('#edit_fitting_history').html(history || '<p class="text-muted" style="font-size:11px">Belum ada perubahan.</p>')

        $('#editFittingModal').modal('show')
    })

    $('#btn_update_fitting').on('click', function () {
        var values = []
        $('.edit_fitting_value').each(function () {
            var raw = $(this).val()
            values.push({
                symbol_id: $(this).data('symbol-id'),
                sample_no: $(this).data('sample'),
                value: raw === '' ? null : raw
            })
        })

        $('.message_error').html('')
        postCallback('updateInspectionGoodsFitting', {
            inspection_sub_detail: $('#edit_fitting_sub_detail').val(),
            reason: $('#edit_fitting_reason').val(),
            inspector: $('#edit_fitting_inspector').val(),
            time: $('#edit_fitting_time').val(),
            qty: $('#edit_fitting_qty').val(),
            standard: $('#edit_fitting_standard').val(),
            no_pp: $('#edit_fitting_no_pp').val(),
            customer: $('#edit_fitting_customer').val(),
            remark: $('#edit_fitting_remark').val(),
            values: values
        }, function (response) {
            swal.close()
            toastr['success'](response.meta.message)
            $('#editFittingModal').modal('hide')
            getCallbackNoSwal('getInspectionGoodsFittings', { 'inspection_detail': betsCurrentShift }, function (r) {
                window.fittingLogCache = r.logs
                window.fittingEntryCache = {}
                ;(r.data || []).forEach(function (entry) { window.fittingEntryCache[entry.inspection_sub_detail] = entry })
                renderFittingList(r.data || [], betsCurrentLocked)
            })
        })
    })

    function renderBetsList(entries, shiftLocked) {
        // Sembunyikan seluruh fieldset Bell End / TS End bila shift ini tidak
        // punya entry BE/TS (mis. shift pipa biasa).
        $('#bets_list_container').closest('fieldset').toggle(entries.length > 0)
        if (!entries.length) {
            $('#bets_list_container').html('<p class="text-muted" style="font-size:12px">Belum ada entri Bell End / TS End pada shift ini.</p>')
            return
        }
        var th = 'padding:6px 8px;border:1px solid #e2e8f0;'
        var td = 'padding:6px 8px;border:1px solid #e2e8f0;'
        var html = ''
        entries.forEach(function (entry) {
            var labels = BETS_LABELS[String(entry.type)]
            var typeName = entry.type == 1 ? 'Bell End' : 'TS End'
            var typeColor = entry.type == 1 ? '#179BAE' : '#6366f1'
            var editBtn = shiftLocked ? '' : '<button class="edit_bets btn btn-sm btn-warning" style="float:right" data-subdetail="' + escapeHtml(entry.inspection_sub_detail) + '"><i class="fa-solid fa-pen mr-1"></i>Ubah</button>'
            var produk = entry.product_relation ? entry.product_relation.marking : '-'
            var panjang = (entry.length_of_pipe === null || entry.length_of_pipe === undefined || entry.length_of_pipe === '') ? '-' : entry.length_of_pipe + ' m'

            html += '<div style="border:1px solid #e2e8f0;border-radius:12px;padding:14px;margin-bottom:14px;background:#fff">'
            html += editBtn
            html += '<div style="margin-bottom:10px">'
                + '<span style="display:inline-block;background:' + typeColor + ';color:#fff;border-radius:6px;padding:2px 9px;font-size:11px;font-weight:600">' + typeName + '</span> '
                + '<span style="font-weight:600;font-size:13px;color:#0f172a">' + escapeHtml(produk) + '</span>'
                + '<div style="color:#64748b;font-size:11px;margin-top:5px;line-height:1.6">'
                + 'Mesin: ' + escapeHtml(machineLabel(entry.machine_relation) || '-')
                + ' &nbsp;·&nbsp; Inspektur: ' + escapeHtml(entry.inspector_relation ? entry.inspector_relation.name : '-')
                + ' &nbsp;·&nbsp; Panjang pipa: ' + escapeHtml(panjang)
                + ' &nbsp;·&nbsp; Kode: ' + escapeHtml(entry.inspection_sub_detail)
                + '</div></div>'

            html += '<table style="width:100%;border-collapse:collapse;font-size:11px">'
                + '<thead><tr style="background:#f1f5f9;color:#475569">'
                + '<th style="' + th + 'text-align:left">Parameter</th>'
                + '<th style="' + th + 'text-align:left">Spesifikasi</th>'
                + '<th style="' + th + '">Pengukuran</th>'
                + '<th style="' + th + '">Titik 1</th>'
                + '<th style="' + th + '">Titik 2</th>'
                + '<th style="' + th + '">Titik 3</th>'
                + '<th style="' + th + '">Status</th>'
                + '</tr></thead><tbody>'

            ;['p1', 'p2', 'p3'].forEach(function (param) {
                var hasSpec = entry[param + '_min'] !== null && entry[param + '_min'] !== undefined && entry[param + '_min'] !== ''
                var spec = hasSpec ? (entry[param + '_min'] + ' – ' + entry[param + '_max'] + ' mm') : '–'
                var min = parseFloat(entry[param + '_min']), max = parseFloat(entry[param + '_max'])
                var cell = function (f) {
                    var v = entry[f]
                    var out = !isNaN(min) && !isNaN(max) && v !== null && v !== undefined && v !== '' && (parseFloat(v) < min || parseFloat(v) > max)
                    return betsPointCell(v, out)
                }
                if (param === 'p3') {
                    var st3 = betsParamStatus(entry, param, ['p3_1', 'p3_2', 'p3_3'])
                    html += '<tr>'
                        + '<td style="' + td + 'font-weight:600">' + labels[param] + '</td>'
                        + '<td style="' + td + 'color:#64748b">' + escapeHtml(spec) + '</td>'
                        + '<td style="' + td + 'text-align:center;color:#94a3b8">—</td>'
                        + cell('p3_1') + cell('p3_2') + cell('p3_3')
                        + '<td style="' + td + 'text-align:center;' + st3.style + '">' + st3.label + '</td></tr>'
                } else {
                    var st = betsParamStatus(entry, param, [param + '_r1_1', param + '_r1_2', param + '_r1_3', param + '_r2_1', param + '_r2_2', param + '_r2_3'])
                    html += '<tr>'
                        + '<td rowspan="2" style="' + td + 'font-weight:600">' + labels[param] + '</td>'
                        + '<td rowspan="2" style="' + td + 'color:#64748b">' + escapeHtml(spec) + '</td>'
                        + '<td style="' + td + 'text-align:center">ke-1</td>'
                        + cell(param + '_r1_1') + cell(param + '_r1_2') + cell(param + '_r1_3')
                        + '<td rowspan="2" style="' + td + 'text-align:center;' + st.style + '">' + st.label + '</td></tr>'
                    html += '<tr>'
                        + '<td style="' + td + 'text-align:center">ke-2</td>'
                        + cell(param + '_r2_1') + cell(param + '_r2_2') + cell(param + '_r2_3') + '</tr>'
                }
            })
            html += '</tbody></table>'
            if (entry.remark) {
                html += '<div style="color:#64748b;font-size:11px;margin-top:9px">Catatan: ' + escapeHtml(entry.remark) + '</div>'
            }
            html += '</div>'
        })
        $('#bets_list_container').html(html)
    }

    function mappingWT(response,id){
        var data =''

        $('#'+id).DataTable().clear();
        $('#'+id).DataTable().destroy();
        for(i = 0; i < response.length; i++ )
            {
                data +=`
                    <tr style ="text-align :left">
                        <td style="text-align:center">${i + 1}</td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_1${i}" value="${escapeHtml(response[i].wt_1)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_2${i}" value="${escapeHtml(response[i].wt_2)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_3${i}" value="${escapeHtml(response[i].wt_3)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_4${i}" value="${escapeHtml(response[i].wt_4)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_5${i}" value="${escapeHtml(response[i].wt_5)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_6${i}" value="${escapeHtml(response[i].wt_6)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_7${i}" value="${escapeHtml(response[i].wt_7)}" /></td>
                        <td><input class="form-control update_wt" data-id="${response[i].id}" data-i ="${i}" type="number" id="dynamic_wt_8${i}" value="${escapeHtml(response[i].wt_8)}" /></td>
                    </tr>
                `
            }
        $(`#${id} > tbody:first`).html(data);
        $('#'+id).DataTable({
            scrollX  : true,
            language: {
                                'paginate': {
                                        'previous': '<span class="prev-icon"><i class="fa-solid fa-arrow-left"></i></span>',
                                        'next': '<span class="next-icon"><i class="fa-solid fa-arrow-right"></i></span>'
                                }
                            },
            // scrollY  :265
        }).columns.adjust()
    }
    $('#btn_add_wt').on('click', function(){
        var data ={
            'update_wt_1' : $('#update_wt_1').val(),
            'update_wt_2' : $('#update_wt_2').val(),
            'update_wt_3' : $('#update_wt_3').val(),
            'update_wt_4' : $('#update_wt_4').val(),
            'update_wt_5' : $('#update_wt_5').val(),
            'update_wt_6' : $('#update_wt_6').val(),
            'update_wt_7' : $('#update_wt_7').val(),
            'update_wt_8' : $('#update_wt_8').val(),
            'inspection_sub_detail' : $('#select_update_detail_inspection_code').val(),
            'detail_inspection_code' : $('#update_detail_inspection_code').val()
        }
        postCallback('addWallThickness', data, function(response){
            swal.close()
            $('#update_wt_1').val('')
            $('#update_wt_2').val('')
            $('#update_wt_3').val('')
            $('#update_wt_4').val('')
            $('#update_wt_5').val('')
            $('#update_wt_6').val('')
            $('#update_wt_7').val('')
            $('#update_wt_8').val('')
            toastr['success'](response.meta.message)
            var data_test = {
                'inspection_sub_detail' : $('#select_update_detail_inspection_code').val(),
                'detail_inspection_code' : $('#update_detail_inspection_code').val()
            }
            getCallbackNoSwal('getWallThickness', data_test, function(response){
                mappingWT(response.data,'wt_step')
            })
        })
    })
    $('#wt_step').on('change','.update_wt', function(){
        var id = $(this).data('id');
        var i = $(this).data('i')
        var $row = $(this).closest('tr');

        var data = {
            'id': id,
            'dynamic_wt_1': $row.find('#dynamic_wt_1' + i).val(),
            'dynamic_wt_2': $row.find('#dynamic_wt_2' + i).val(),
            'dynamic_wt_3': $row.find('#dynamic_wt_3' + i).val(),
            'dynamic_wt_4': $row.find('#dynamic_wt_4' + i).val(),
            'dynamic_wt_5': $row.find('#dynamic_wt_5' + i).val(),
            'dynamic_wt_6': $row.find('#dynamic_wt_6' + i).val(),
            'dynamic_wt_7': $row.find('#dynamic_wt_7' + i).val(),
            'dynamic_wt_8': $row.find('#dynamic_wt_8' + i).val(),
        };

        postCallbackNoSwal('updateWallThickness', data, function(response){
            toastr['success'](response.meta.message)
            var data_test = {
                'inspection_sub_detail' : $('#select_update_detail_inspection_code').val(),
                'detail_inspection_code' : $('#update_detail_inspection_code').val()
            }
            getCallbackNoSwal('getWallThickness', data_test, function(response){
                mappingWT(response.data,'wt_step')
            })

        })
     })
     $('#select_update_detail_inspection_code').on('change', function(){
        var data ={
            'inspection_sub_detail' : $('#select_update_detail_inspection_code').val(),
            'detail_inspection_code' : $('#update_detail_inspection_code').val()
        }
        getCallbackNoSwal('getWallThickness', data, function(response){
            mappingWT(response.data,'wt_step')
        })

     })

// ===== Bell End / TS End: edit entry dari modal Detail =====
    $(document).on('click', '.edit_bets', function () {
        var entry = window.betsEntryCache[$(this).data('subdetail')]
        if (!entry) return
        var labels = BETS_LABELS[String(entry.type)]
        $('#edit_bets_sub_detail').val(entry.inspection_sub_detail)
        $('#edit_bets_machine_id').val(entry.machine_id)
        $('#edit_bets_inspector').val(entry.inspector)
        $('#edit_bets_title').text((entry.type == 1 ? 'BELL END' : 'TS END') + ' — ' + (entry.product_relation ? entry.product_relation.marking : '') + ' — ' + entry.inspection_sub_detail)
        $('#edit_bets_length_of_pipe').val(entry.length_of_pipe)
        $('#edit_bets_remark').val(entry.remark)
        $('#edit_bets_reason').val('')
        var html = ''
        ;['p1', 'p2', 'p3'].forEach(function (param) {
            var spec = (entry[param + '_min'] || '-') + ' - ' + (entry[param + '_max'] || '-')
            html += '<div class="row"><div class="col-3 mt-2"><p>' + labels[param] + '<br><small>Spec: ' + escapeHtml(spec) + '</small></p></div><div class="col-9">'
            var fields = param === 'p3' ? ['p3_1', 'p3_2', 'p3_3'] : [param + '_r1_1', param + '_r1_2', param + '_r1_3', param + '_r2_1', param + '_r2_2', param + '_r2_3']
            fields.forEach(function (f, idx) {
                if (idx % 3 === 0) html += '<div class="row mb-1">'
                html += '<div class="col-4"><input type="number" step="any" class="form-control" id="edit_bets_' + f + '" value="' + (entry[f] ?? '') + '"></div>'
                if (idx % 3 === 2) html += '</div>'
            })
            html += '</div></div>'
        })
        $('#edit_bets_values').html(html)
        var logs = (window.betsLogCache || {})[entry.inspection_sub_detail] || []
        var logHtml = ''
        logs.forEach(function (log) {
            logHtml += '<tr><td>' + limsFormatDateTime(log.created_at) + '</td><td>' + escapeHtml(log.creator_relation ? log.creator_relation.name : '') + '</td><td>' + escapeHtml(log.remark) + '</td></tr>'
        })
        $('#bets_log_table tbody').html(logHtml)
        $('#editBetsModal').modal('show')
    })

    $('#btn_update_bets').on('click', function () {
        var data = {
            'inspection_sub_detail': $('#edit_bets_sub_detail').val(),
            'machine_id': $('#edit_bets_machine_id').val(),
            'inspector': $('#edit_bets_inspector').val(),
            'length_of_pipe': $('#edit_bets_length_of_pipe').val(),
            'bets_remark': $('#edit_bets_remark').val(),
            'reason': $('#edit_bets_reason').val(),
        }
        BETS_FIELDS.forEach(function (f) { data[f] = $('#edit_bets_' + f).val() })
        $('.message_error').html('')
        postCallback('updateInspectionGoodsBets', data, function (response) {
            swal.close()
            toastr['success'](response.meta.message)
            $('#editBetsModal').modal('hide')
            // Refresh daftar di modal Detail juga, pakai shift & lock state
            // terakhir yang dibuka, supaya nilai baru terlihat tanpa tutup-buka modal.
            if (betsCurrentShift) {
                getCallbackNoSwal('getInspectionGoodsBets', { 'inspection_detail': betsCurrentShift }, function (r) {
                    window.betsLogCache = r.logs
                    renderBetsList(r.data, betsCurrentLocked)
                    window.betsEntryCache = {}
                    r.data.forEach(function (entry) { window.betsEntryCache[entry.inspection_sub_detail] = entry })
                })
            }
        })
    })

    getCallbackNoSwal('getLocation', null, function (response) {
        var options = '<option value="">* - All Office</option>'
        $.each(response.data, function (i, location) {
            options += '<option value="' + location.id + '">' + escapeHtml(location.name) + '</option>'
        })
        $('#bets_resume_office').html(options)
    })
    $('#btn_export_bets_resume').on('click', function () {
        var month = $('#bets_resume_month').val()
        if (!month) { toastr['warning']('Pilih bulan dulu'); return }
        window.open('exportInspectionGoodBetsResume?month=' + month + '&office=' + ($('#bets_resume_office').val() || ''), '_blank')
        $('#betsResumeModal').modal('hide')
    })

// Function
