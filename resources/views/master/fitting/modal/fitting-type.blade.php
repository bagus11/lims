<div class="modal fade" id="fittingTypeModal" tabindex="-1" role="dialog" aria-labelledby="fittingTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-mainCore">
                <b id="fittingTypeModalTitle" style="font-size:12px">Tambah Jenis Fitting</b>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="fitting_id">
                <div class="row">
                    <div class="col-md-4 mt-2"><p for="">Kode</p></div>
                    <div class="col-md-8">
                        <input type="text" id="fitting_code" class="form-control" maxlength="100" placeholder="mis. TS-SOCKET">
                        <span class="code_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Nama Jenis</p></div>
                    <div class="col-md-8">
                        <input type="text" id="fitting_name" class="form-control" maxlength="255" placeholder="mis. TS SOCKET">
                        <span class="name_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Jumlah Pengukuran</p></div>
                    <div class="col-md-8">
                        <input type="number" id="fitting_measurement_count" class="form-control" min="1" max="50" value="5">
                        <span class="measurement_count_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Status</p></div>
                    <div class="col-md-8">
                        <select id="fitting_status" class="form-control">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <span class="status_error text-danger"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-end">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" id="btn_save_fitting" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-check mr-1"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>
