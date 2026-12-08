<div class="modal fade" id="editFittingModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-mainCore">
                <b style="font-size: 12px">Ubah Entry Fitting</b>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-0 mx-2">
                <input type="hidden" id="edit_fitting_sub_detail">
                <p style="font-size:11px" class="mt-2 mb-0"><b id="edit_fitting_title"></b></p>

                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Identitas</legend>
                    <div class="row">
                        <div class="col-2 mt-2"><p>Inspector</p></div>
                        <div class="col-4">
                            <select id="edit_fitting_inspector" class="form-control"></select>
                            <span class="message_error inspector_error text-red block"></span>
                        </div>
                        <div class="col-2 mt-2"><p>Jam</p></div>
                        <div class="col-4">
                            <input type="time" id="edit_fitting_time" class="form-control">
                        </div>
                        <div class="col-2 mt-2"><p>Jumlah</p></div>
                        <div class="col-4"><input type="text" id="edit_fitting_qty" class="form-control"></div>
                        <div class="col-2 mt-2"><p>Standard</p></div>
                        <div class="col-4"><input type="text" id="edit_fitting_standard" class="form-control"></div>
                        <div class="col-2 mt-2"><p>No. PP</p></div>
                        <div class="col-4"><input type="text" id="edit_fitting_no_pp" class="form-control"></div>
                        <div class="col-2 mt-2"><p>Customer</p></div>
                        <div class="col-4"><input type="text" id="edit_fitting_customer" class="form-control"></div>
                    </div>
                </fieldset>

                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Hasil Ukur</legend>
                    <div id="edit_fitting_grid"></div>
                </fieldset>

                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Keterangan & Alasan</legend>
                    <div class="row">
                        <div class="col-2 mt-2"><p>Keterangan</p></div>
                        <div class="col-10"><textarea id="edit_fitting_remark" class="form-control" rows="2"></textarea></div>
                        <div class="col-2 mt-2"><p>Alasan ubah <span class="text-danger">*</span></p></div>
                        <div class="col-10">
                            <textarea id="edit_fitting_reason" class="form-control" rows="2" placeholder="Wajib diisi — alasan perubahan tercatat di riwayat"></textarea>
                            <span class="message_error reason_error text-red block"></span>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Riwayat Perubahan</legend>
                    <div id="edit_fitting_history"></div>
                </fieldset>
            </div>
            <div class="modal-footer justify-content-end">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" id="btn_update_fitting" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-check mr-1"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
</div>
