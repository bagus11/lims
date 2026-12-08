<div class="modal fade" id="fittingSymbolModal" tabindex="-1" role="dialog" aria-labelledby="fittingSymbolModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-mainCore">
                <b id="fittingSymbolModalTitle" style="font-size:12px">Tambah Simbol</b>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="fitting_symbol_id">
                <div class="row">
                    <div class="col-md-4 mt-2"><p for="">Simbol</p></div>
                    <div class="col-md-8">
                        <input type="text" id="fitting_symbol" class="form-control" maxlength="50" placeholder="mis. D">
                        <p class="mb-0" style="font-size:10px">Huruf besar dan kecil dibedakan: D (diameter luar) tidak sama dengan d (diameter dalam).</p>
                        <span class="symbol_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Urutan</p></div>
                    <div class="col-md-8">
                        <input type="number" id="fitting_symbol_order" class="form-control" min="1" max="99" value="1">
                        <span class="order_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Satuan</p></div>
                    <div class="col-md-8">
                        <input type="text" id="fitting_symbol_uom" class="form-control" maxlength="20" value="mm">
                        <span class="uom_error text-danger"></span>
                    </div>
                    <div class="col-md-4 mt-2"><p for="">Status</p></div>
                    <div class="col-md-8">
                        <select id="fitting_symbol_status" class="form-control">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <span class="status_error text-danger"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-end">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" id="btn_save_fitting_symbol" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-check mr-1"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>
