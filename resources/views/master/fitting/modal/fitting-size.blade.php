<div class="modal fade" id="fittingSizeModal" tabindex="-1" role="dialog" aria-labelledby="fittingSizeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-mainCore">
                <b id="fittingSizeModalTitle" style="font-size:12px">Tambah Ukuran</b>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="fitting_size_id">
                <div class="row">
                    <div class="col-md-4 mt-2"><p for="">Ukuran</p></div>
                    <div class="col-md-8">
                        <input type="text" id="fitting_size" class="form-control" maxlength="100" placeholder="mis. 63 atau 8 X 6">
                        <span class="size_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Status</p></div>
                    <div class="col-md-8">
                        <select id="fitting_size_status" class="form-control">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <span class="status_error text-danger"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-end">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" id="btn_save_fitting_size" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-check mr-1"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>
