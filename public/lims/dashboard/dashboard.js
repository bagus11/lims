getCallbackNoSwal('getApprovalUser', null, function(response){
   mappingApproval(response.data)

})
// Tag modul dibaca dari inspection_type — dulu tiap baris mencetak kalimat
// remark yang sama persis ("Approval for ... Inspection"), jadi tidak
// membedakan apa pun.
var APPROVAL_TAGS = { 1: 'LAB', 2: 'IM', 3: 'IG', 4: 'RG' }

/** Umur antrean dalam jam; dipakai untuk label dan panjang garis umur. */
function approvalAgeHours(createdAt) {
    if (!createdAt) return 0
    // "2026-12-08 07:00:00" -> Safari menolak format ini tanpa 'T'
    var parsed = new Date(String(createdAt).replace(' ', 'T'))
    if (isNaN(parsed)) return 0
    return Math.max(0, (Date.now() - parsed.getTime()) / 36e5)
}

function approvalAgeLabel(hours) {
    if (hours < 1) return 'baru'
    if (hours < 24) return Math.floor(hours) + ' jam'
    return Math.floor(hours / 24) + ' hari'
}

/**
 * Ambang umur dipatok harian dan longgar. Antrean nyata di produksi berumur
 * 7 s/d 121 hari: skala jam — atau ambang seminggu — membuat SEMUA baris
 * merah sehingga warnanya tidak menunjuk apa pun. Peringkatnya sudah dibawa
 * angka yang terurut; warna hanya menandai yang benar-benar mandek.
 */
function approvalAgeLevel(hours) {
    var days = hours / 24
    if (days >= 30) return 'late'
    if (days >= 8) return 'warn'
    return 'ok'
}

function mappingApproval(response){
    // tunggakan: yang paling tua paling perlu dilihat, jadi ditaruh di atas
    var items = (response || []).slice().sort(function (a, b) {
        return approvalAgeHours(b.created_at) - approvalAgeHours(a.created_at)
    })

    var rows = ''
    for (var i = 0; i < items.length; i++) {
        var item = items[i]
        var hours = approvalAgeHours(item.created_at)
        var level = approvalAgeLevel(hours)
        var tag = APPROVAL_TAGS[parseInt(item.inspection_type)] || '—'

        rows += '<li>' +
            '<div class="qc-row">' +
                '<span class="qc-mono qc-row__age' + (level === 'ok' ? '' : ' qc-row__age--' + level) + '">' + approvalAgeLabel(hours) + '</span>' +
                '<span class="qc-row__tag">' + escapeHtml(tag) + '</span>' +
                '<span class="qc-mono qc-row__code" title="' + escapeHtml(item.transaction_code) + '">' + escapeHtml(item.transaction_code) + '</span>' +
                '<button type="button" class="qc-row__open" title="Buka transaksi" ' +
                    'onclick="detail(\'' + escapeHtml(item.transaction_code) + '\',\'' + escapeHtml(item.inspection_type) + '\',\'' + escapeHtml(item.type) + '\')">' +
                    '<i class="fa-solid fa-arrow-right"></i>' +
                '</button>' +
            '</div>' +
        '</li>'
    }

    $('#apporval_container').html(rows || '<li class="qc-empty">Tidak ada yang menunggu persetujuan Anda.</li>')
}
$('#btn_ig_approve').on('click', function(){
    var data ={
        'approval_insepection_goods_shift_id'   : $('#approval_insepection_goods_shift_id').val(),
        'transaction_code'                      : $('#ig_id').val(),
        'ig_remark'                             : $('#ig_remark').val(),
        'inspection_type'                       :3,
        'type'                                  :1
    }
   postCallback('updateInspectionGoodsApproval',data, function(response){
    swal.close()
    $('#detailSubDetailInspection').modal('hide')
    toastr['success'](response.meta.message)
    var transaction_code = $('#ig_id').val()
    getCallbackNoSwal('getApprovalUser', null, function(response){
        mappingApproval(response.data)

     })

   })
})
onChange('select_approval_insepection_goods_shift','approval_insepection_goods_shift_id')
$(document).on('click','.subdetailinspection', function(e){
    var subdetail = $(this).data('subdetail')
   mapping_progress(subdetail)
})
onChange('select_approval_resin','approval_resin')
$('#btn_imr_approval').on('click', function(){
    var data = {
        'approval_resin'                        : $('#approval_resin').val(),
        'transaction_code'                      : $('#approval_material_id').val(),
        'imr_remark'                            : $('#imr_remark').val(),
        'inspection_type'                       :2,
        'type'                                  :1
    }
    postCallback('updateInspectionGoodsApproval',data, function(response){
        swal.close()
        toastr['success'](response.meta.message)
        $('#detailResinModal').modal('hide')
        getCallbackNoSwal('getApprovalUser', null, function(response){
            mappingApproval(response.data)
        })
    })
})
onChange('select_approval_pellet', 'approval_pellet')
$('#btn_approval_pellet').on('click', function(){
    var rawText = $('#label_pellet_inspection_code').text().trim();
    var data = {
        imr_pellet_remark: $('#imr_pellet_remark').val(),
        approval_pellet: $('#approval_pellet').val(),
        label_pellet_inspection_code: rawText.replace(':', '').trim(),
        type: 2,
        inspection_type : 2
    };
    console.log(data)
       postCallback('updateInspectionGoodsApproval',data, function(response){
        swal.close()
        toastr['success'](response.meta.message)
        $('#detailPelletModal').modal('hide')
        getCallbackNoSwal('getApprovalUser', null, function(response){
            mappingApproval(response.data)
        })
    })

});

function detail(transaction_code,inspection_type,type){
    if(inspection_type == 1 && type == 1){
        getCallback('getProductLaboratoryDetail', { laboratory_code: transaction_code }, function(response){
            swal.close()
            dashboardMapLaboratoryApproval(response.data)
            $('#dashboardLaboratoryApprovalModal').modal('show')
        })
    }
    else if(inspection_type == 3 && type== 1){
        var data ={
            'inspection_detail' : transaction_code,
        }
        $('#detailSubDetailInspection').modal('show')

        getCallback('mappingInspectionProgress',data, function(response){
            swal.close()
            $('#ig_id').val(response.detail.inspection_detail)
            var progress_tab = ''; // Initialize the progress_tab variable
            var responseData = response.data; // Use a different variable name to avoid conflicts
            $('#ig_footer').prop('hidden', false)
            $('#ig_approval_container').prop('hidden', false)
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
                <i class="ni ni-sound-wave mr-2"></i>progress ${i + 1}
                </a>
                </li>
                `;
            }

            // Update the HTML content of the tab progress element
            $('#tab_progress').html(progress_tab);
            $('#label_user_id').html(': ' + escapeHtml(response.detail.user_relation.name))
            $('#label_time').val(response.detail.time)
            $('#label_machine').html(': ' + escapeHtml(response.detail.machine_relation.name))
            $('#label_product').html(': ' + escapeHtml(response.detail.product_relation.marking))
            $('#label_manufacturing_code').html(': ' + escapeHtml(response.detail.product_relation.marking))
            $('#label_length_of_pipe').html(': ' + escapeHtml(response.detail.length_of_pipe))
            $('#label_material').html(': ' + escapeHtml(response.detail.material_relation.name))
            $('#label_tape_diameter').html(': ' + escapeHtml(response.detail.tape_diameter))

            $('#label_appearance_of_pipe').html(': ' + escapeHtml(response.detail.appearance_of_pipe))
            $('#label_marking').html(': ' + escapeHtml(response.detail.marking))
            $('#label_condition_pipe_of_cut').html(': ' + escapeHtml(response.detail.condition_pipe_of_cut))
            $('#label_angle_pipe_of_spigot').html(': ' + escapeHtml(response.detail.angle_pipe_of_spigot))
            $('#label_color_of_pipes').html(': ' + escapeHtml(response.detail.color_of_pipes))
            mappingWT(response.wt,'label_wt')
            $('#label_evaluation_spec').html(': ' + escapeHtml(response.detail.evaluation_spec))

        })
    }
    else if(inspection_type == '2' && type == '1'){
        var data ={
            'inspection_code' : transaction_code,
        }
       getCallback('getResinInspection',data,function(response){
            swal.close()
            if(response.detail.type == 1){
                $('#detailResinModal').modal('show')
                $('.approval_resin_container').prop('hidden', false)
                // General Information
                $('#approval_material_id').val(response.detail.inspection_code)
                $('#label_resin_inspection_code').html(': ' + escapeHtml(response.detail.inspection_code))
                $('#label_resin_location').html(': ' + escapeHtml(response.detail.location_relation.name))
                $('#label_resin_inspector').html(': ' + escapeHtml(response.detail.inspector_relation.name))
                $('#label_resin_supplier').html(': ' + escapeHtml(response.detail.supplier_relation.name))
                $('#label_resin_brand').html(': ' + escapeHtml(response.detail.merk))
                $('#label_resin_standard').html(': ' + escapeHtml(response.detail.standard))
                $('#label_resin_certificate').html(': ' + escapeHtml(response.detail.certificate))
                $('#label_resin_weight').html(': ' + escapeHtml(response.detail.weight) + ' kg')
                $('#label_resin_amount').html(': ' + escapeHtml(response.detail.amount) + ' sak')
                $('#label_resin_no_lot').html(': ' + escapeHtml(response.detail.no_lot))
            // General Information
            // Bulk Density
                $('label_canvas#resin_graphic').remove()
                $('label_canvas#resin_graphic_container').remove();
                $('#label_resin_product_id').html(': ' + escapeHtml(response.detail.material_relation.name))
                $("#label_resin_step").html(': ' + escapeHtml(response.header.step))
                $('#label_resin_spec').html(': ' + escapeHtml(response.detail.material_relation.spec))
                $('#label_resin_min').html(': ' + escapeHtml(response.min.value))
                $('#label_resin_max').html(': ' + escapeHtml(response.max.value))
                let limitedNumber = response.avg !== null ? Number(response.avg).toFixed(5) : '-';
                $('#label_resin_avg').html(': ' + escapeHtml(limitedNumber))
                if(response.data.length > 0){
                    var data = []
                    var label =[]
                    var masterColor ='#293462'
                    var color = []
                    var detail = ''
                    $('#label_step_container').empty()
                    for (let i = 0; i < response.data.length; i++) {
                        data.push(response.data[i].value);
                        label.push(response.data[i].step);
                        color.push(masterColor); // Assign the same masterColor to each item

                        // Ensure the input displays the full precision value
                        const formattedValue = parseFloat(response.data[i].value);

                        detail += `
                            <div class="col-6">
                                <p>Step ${i + 1} : ${formattedValue}</p>
                            </div>
                        `;
                    }

                    $('#label_step_container').html(detail)
                    $('#label_resin_graphic_container').append('<canvas id="label_resin_graphic" style="width:50px !important; height:50px !important" ></canvas>')
                    var canvas = document.getElementById("label_resin_graphic");
                    var chart = canvas.getContext('2d')
                    pieChart('Bulk Density',label,data,color,'line',chart)
                }

                 // Density Properties
                    $('#label_vivsible_properties').html(': ' + escapeHtml(response.header.visible_properties))
                    $('#label_resin_package').html(': ' + escapeHtml(response.header.packaging))
                    $('#label_resin_color').html(': ' + escapeHtml(response.header.color))
                    $('#label_resin_particle_size').html(': ' + escapeHtml(response.header.particle_size))
                    $('#label_resin_volatile_matter').html(': ' + escapeHtml(response.header.volatile_matter))
                    $('#label_resin_amount_per_sak').html(': ' + escapeHtml(response.header.amount))
                    $('#label_resin_weight_per_sak').html(': ' + escapeHtml(response.header.weight))
                    $('#label_resin_remark').html(': ' + escapeHtml(response.detail.remark))
                    $('#label_resin_pof_number').html(': ' + escapeHtml(response.detail.no_pof))
                // Density Properties
            }
            else if(response.detail.type == 2){
                  $(document).ready(function() {
                      $('.approval_pellet_container').prop('hidden', false)
                      $('#detailPelletModal').modal('show')
                  })
                   // General Information
                    $('#btn_approval_pellet').prop('hidden', false)
                    $('#label_pellet_inspection_code').html(': ' + escapeHtml(response.detail.inspection_code))
                    $('#label_pellet_location').html(': ' + escapeHtml(response.detail.location_relation.name))
                    $('#label_pellet_inspector').html(': ' + escapeHtml(response.detail.inspector_relation.name))
                    $('#label_pellet_supplier').html(': ' + escapeHtml(response.detail.supplier_relation.name))
                    $('#label_pellet_brand').html(': ' + escapeHtml(response.detail.merk))
                    $('#label_pellet_standard').html(': ' + escapeHtml(response.detail.standard))
                    $('#label_pellet_certificate').html(': ' + escapeHtml(response.detail.certificate))
                    $('#label_pellet_weight').html(': ' + escapeHtml(response.detail.weight) + ' kg')
                    $('#label_pellet_amount').html(': ' + escapeHtml(response.detail.amount) + ' sak')
                    $('#label_pellet_no_lot').html(': ' + escapeHtml(response.detail.no_lot))
                // General Information
                // Detail Inspectoin
                    $('#label_pellet_amount_per_sak').html(': ' + escapeHtml(response.header.amount_per_sak) + ' sak')
                    $('#label_pellet_visible_properties').html(': ' + escapeHtml(response.header.visible_properties))
                    $('#label_pellet_packaging').html(': ' + escapeHtml(response.header.packaging))
                    $('#label_pellet_weight_per_sak').html(': ' + escapeHtml(response.header.weight_per_sak) + ' kg')
                    $('#label_pelet_mfr').html(': ' + response.header.mfr + ' G/10 mm')
                    $('#label_pellet_remark').html(': ' + escapeHtml(response.detail.remark))
                    $('#label_pellet_pof_number').html(': ' + escapeHtml(response.detail.no_pof))
                // Detail Inspectoin
                }
       })
    }
    else if(inspection_type == 2 && type == 2){
        var data ={
            'inspection_code' : transaction_code,
        }

       getCallback('getPelletInspection',data,function(response){
        swal.close()
                // General Information
                    $('#label_pellet_inspection_code').html(': ' + escapeHtml(response.detail.inspection_code))
                    $('#label_pellet_location').html(': ' + escapeHtml(response.detail.location_relation.name))
                    $('#label_pellet_inspector').html(': ' + escapeHtml(response.detail.inspector_relation.name))
                    $('#label_pellet_supplier').html(': ' + escapeHtml(response.detail.supplier_relation.name))
                    $('#label_pellet_brand').html(': ' + escapeHtml(response.detail.merk))
                    $('#label_pellet_standard').html(': ' + escapeHtml(response.detail.standard))
                    $('#label_pellet_certificate').html(': ' + escapeHtml(response.detail.certificate))
                    $('#label_pellet_weight').html(': ' + escapeHtml(response.detail.weight) + ' kg')
                    $('#label_pellet_amount').html(': ' + escapeHtml(response.detail.amount) + ' sak')
                    $('#label_pellet_no_lot').html(': ' + escapeHtml(response.detail.no_lot))
                // General Information
                // Detail Inspectoin
                        $('#label_pellet_amount_per_sak').html(': ' + escapeHtml(response.header.amount_per_sak) + ' sak')
                        $('#label_pellet_visible_properties').html(': ' + escapeHtml(response.header.visible_properties))
                        $('#label_pellet_packaging').html(': ' + escapeHtml(response.header.packaging))
                        $('#label_pellet_weight_per_sak').html(': ' + escapeHtml(response.header.weight_per_sak) + ' kg')
                        $('#label_pelet_mfr').html(': ' + response.header.mfr + ' G/10 mm')
                        $('#label_pellet_remark').html(': ' + escapeHtml(response.detail.remark))
                        $('#label_pellet_pof_number').html(': ' + escapeHtml(response.detail.no_pof))
                // Detail Inspectoin
        $('#detailPelletModal').modal('show')
        $('.approval_pellet_container').prop('hidden', false)
        $('#btn_approval_pellet').prop('hidden', false)
       })
    }
    else if(inspection_type == '4' && type == '1'){
        getCallback('getResalesGoodApprovalDetail', { transaction_code: transaction_code }, function(response){
            swal.close()
            dashboardMapResalesApproval(response.data, response.details || [], response.history || [])
            $('#dashboardResalesApprovalModal').modal('show')
        })
    }


}

$('#btn_laboratory_approval').on('click', function(){
    var data = {
        laboratory_code: $('#dashboard_laboratory_code').val(),
        decision: $('#dashboard_laboratory_decision').val(),
        remark: $('#dashboard_laboratory_remark').val()
    }
    postCallback('updateLaboratoryApproval', data, function(response){
        swal.close()
        toastr['success'](response.meta.message)
        $('#dashboardLaboratoryApprovalModal').modal('hide')
        getCallbackNoSwal('getApprovalUser', null, function(result){
            mappingApproval(result.data)
        })
    })
})

function dashboardMapLaboratoryApproval(header){
    $('#dashboard_laboratory_code').val(header.laboratory_code)
    $('#dashboardLaboratoryApprovalTitle').text('Laboratory Approval · ' + header.laboratory_code)
    $('#dashboard_laboratory_decision, #dashboard_laboratory_remark').val('')
    $('#dashboard_laboratory_decision').trigger('change')
    $('#dashboardLaboratoryApprovalModal .text-danger').html('')

    var product = header.product_relation || {}
    var method = header.method_snapshot || {}
    var location = header.location_relation || {}
    var summary = [
        ['Product', (product.seri || '-') + ' · ' + (product.ukuran || '-')],
        ['Method', (method.code || '-') + ' · ' + (method.name || '-')],
        ['Location / Shift', (location.name || '-') + ' · Shift ' + (header.shift || '-')],
        ['Test Date', header.test_date || '-']
    ]
    var summaryHtml = ''
    summary.forEach(function(item){
        summaryHtml += '<div class="col-md-3 mb-2"><div class="p-3 bg-light rounded"><small class="text-muted d-block">' + dashboardLaboratoryEscape(item[0]) + '</small><b style="font-size:11px">' + dashboardLaboratoryEscape(item[1]) + '</b></div></div>'
    })
    $('#dashboard_laboratory_summary').html(summaryHtml)

    var resultHtml = ''
    ;(header.details_relation || []).forEach(function(detail){
        var result = '-'
        if(detail.result_type_snapshot === 'numeric') {
            result = detail.result_value === null ? '-' : detail.result_value + (detail.unit_snapshot ? ' ' + detail.unit_snapshot : '')
        } else if(detail.result_type_snapshot === 'boolean') {
            result = detail.boolean_result === null ? '-' : (detail.boolean_result ? 'Yes / Pass' : 'No / Fail')
        } else {
            result = detail.text_result || '-'
        }
        var measurement = (detail.measurements_relation || []).map(function(item){ return item.value }).join(', ')
        resultHtml += '<div class="border rounded p-3 mb-2"><div class="row align-items-center"><div class="col-md-4"><b>' + detail.sequence + '. ' + dashboardLaboratoryEscape(detail.parameter_name_snapshot) + '</b><small class="text-muted d-block">' + dashboardLaboratoryEscape(dashboardLaboratoryStandard(detail.standard_snapshot || {}, detail.unit_snapshot)) + '</small></div>' +
            '<div class="col-md-3"><small class="text-muted d-block">Result</small><b>' + dashboardLaboratoryEscape(result) + '</b></div>' +
            '<div class="col-md-3"><small class="text-muted d-block">Measurements</small><span style="font-size:11px">' + dashboardLaboratoryEscape(measurement || '-') + '</span></div>' +
            '<div class="col-md-2 text-right">' + dashboardLaboratoryEvaluation(detail.evaluation) + '</div></div></div>'
    })
    $('#dashboard_laboratory_results').html(resultHtml || '<div class="text-muted text-center py-3">No laboratory result.</div>')
}

function dashboardLaboratoryStandard(standard, unit){
    var suffix = unit ? ' ' + unit : ''
    if(standard.expected_value !== null && standard.expected_value !== undefined && standard.expected_value !== '') return 'Expected: ' + standard.expected_value
    if(standard.operator === 'BETWEEN') return 'Standard: ' + standard.min_value + ' – ' + standard.max_value + suffix
    if(standard.operator === '>=') return 'Standard: ≥ ' + standard.min_value + suffix
    if(standard.operator === '<=') return 'Standard: ≤ ' + standard.max_value + suffix
    if(standard.operator === '=') return 'Standard: = ' + standard.target_value + suffix
    return 'Observation only'
}

function dashboardLaboratoryEvaluation(evaluation){
    if(evaluation === 'GOOD') return '<span class="badge badge-success">GOOD</span>'
    if(evaluation === 'NO_GOOD') return '<span class="badge badge-danger">NO GOOD</span>'
    return '<span class="badge badge-light">N/A</span>'
}

function dashboardLaboratoryEscape(value){
    return window.escapeHtml ? window.escapeHtml(value) : $('<div>').text(value === null || value === undefined ? '' : value).html()
}

$('#btn_resales_approval').on('click', function(){
    var data = {
        transaction_code: $('#dashboard_resales_code').val(),
        decision: $('#dashboard_resales_decision').val(),
        remark: $('#dashboard_resales_remark').val()
    }
    postCallback('updateResalesGoodsApproval', data, function(response){
        swal.close()
        toastr['success'](response.meta.message)
        $('#dashboardResalesApprovalModal').modal('hide')
        getCallbackNoSwal('getApprovalUser', null, function(result){
            mappingApproval(result.data)
        })
    })
})

function dashboardMapResalesApproval(header, details, history){
    var esc = dashboardLaboratoryEscape
    $('#dashboard_resales_code').val(header.transaction_code)
    $('#dashboardResalesApprovalTitle').text('Resales Goods Approval · ' + header.transaction_code)
    $('#dashboard_resales_decision, #dashboard_resales_remark').val('')
    $('#dashboard_resales_decision').trigger('change')
    $('#dashboardResalesApprovalModal .text-danger').html('')

    var product = header.product_relation || {}
    var location = header.location_relation || {}
    var supplier = header.supplier_relation || {}
    var inspector = header.inspector_relation || {}
    // isi kotak nilai di section Transaction Information (tanpa prefiks ':')
    var fields = {
        product: (product.name || '-') + (product.size ? ' · ' + product.size : ''),
        location: location.name || location.initial || '-',
        supplier: (supplier.name || '-') + ' / ' + ((header.produsen_relation || {}).name || '-'),
        inspector: inspector.name || '-',
        qty: (header.quantity !== null && header.quantity !== undefined ? header.quantity : '-') + (product.uom ? ' ' + product.uom : ''),
        type: header.type || '-',
        no_pf: header.no_pf || '-',
        cert: (header.certificate || '-') + ' / ' + (header.standard || '-'),
        keterangan: header.keterangan || '-'
    }
    Object.keys(fields).forEach(function(key){
        $('#dashboard_resales_' + key).html(esc(fields[key]))
    })

    var detailHtml = ''
    details.forEach(function(detail, index){
        var specs = detail.spesification || []
        var specHtml = ''
        specs.forEach(function(sp){
            if (sp && typeof sp === 'object') {
                var sym = (sp.symbol || '').toString().trim()
                var val = (sp.value || '').toString().trim()
                if (sym === '' && val === '') return
                specHtml += '<span class="badge badge-primary mr-1 mb-1" style="font-size:11px"><b>' + esc(sym) + '</b>' + (val !== '' ? ': ' + esc(val) : '') + '</span>'
            } else if (sp) {
                specHtml += '<span class="badge badge-light mr-1 mb-1" style="font-size:11px">' + esc(sp) + '</span>'
            }
        })
        detailHtml += '<div class="qc-inspection-modal__steps mb-2"><div class="row align-items-center">' +
            '<div class="col-md-3"><b style="font-size:12px">' + (index + 1) + '. ' + esc((detail.product_relation || {}).name || 'Detail') + '</b></div>' +
            '<div class="col-md-9">' + (specHtml || '<small class="text-muted"><i>(no spec filled)</i></small>') + '</div>' +
            '</div></div>'
    })
    $('#dashboard_resales_details').html(detailHtml || '<div class="text-muted text-center py-3">No detail row.</div>')

    // approval history sengaja tidak ditampilkan di modal ini (permintaan QC)
}
function mapping_progress(subdetail){
    var data ={
        'inspection_sub_detail': subdetail
    }
    getCallback('detailInspectionProgress',data, function(response){
        swal.close()

        $('#label_user_id').html(': ' + escapeHtml(response.detail.user_relation.name))
        $('#label_time').val(response.detail.time)
        $('#label_machine').html(': ' + escapeHtml(response.detail.machine_relation.name))
        $('#label_product').html(': ' + escapeHtml(response.detail.product_relation.marking))
        $('#label_manufacturing_code').html(': ' + escapeHtml(response.detail.product_relation.marking))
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

/**
 * The layout sweeps $(".select2") twice -- once inline and once on ready --
 * and that sweep also matches the container span select2 itself creates. Any
 * init that runs between the two sweeps ends up with a second, empty widget on
 * top of the real one, so initialise after ready and destroy first.
 */
function initDashboardSelect2(selector, options) {
    $(selector).each(function () {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy')
        }
    })
    $(selector).select2(options)
}

$(function () {
    initDashboardSelect2('#dashboard_laboratory_decision', { width: '100%', dropdownParent: $('#dashboardLaboratoryApprovalModal') })
    initDashboardSelect2('#dashboard_resales_decision', { width: '100%', dropdownParent: $('#dashboardResalesApprovalModal') })
})
