<div class="modal fade" id="editBetsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-mainCore">
                <b style="font-size: 12px">Edit Bell End / TS End</b>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-0 mx-2">
                <input type="hidden" id="edit_bets_sub_detail">
                <input type="hidden" id="edit_bets_machine_id">
                <input type="hidden" id="edit_bets_inspector">
                <p style="font-size:11px" class="mt-2 mb-0"><b id="edit_bets_title"></b></p>
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Hasil Ukur</legend>
                    <div id="edit_bets_values"><!-- diisi JS: baris input per parameter --></div>
                </fieldset>
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">Lainnya</legend>
                    <div class="row">
                        <div class="col-2 mt-2"><p>Length of Pipe</p></div>
                        <div class="col-4"><input type="number" step="any" class="form-control" id="edit_bets_length_of_pipe"></div>
                        <div class="col-2 mt-2"><p>Remark</p></div>
                        <div class="col-4"><textarea class="form-control" id="edit_bets_remark" rows="1"></textarea></div>
                        <div class="col-2 mt-2"><p>Reason <span class="text-red">*</span></p></div>
                        <div class="col-10"><textarea class="form-control" id="edit_bets_reason" rows="2"></textarea>
                            <span class="message_error reason_error text-red block"></span></div>
                    </div>
                </fieldset>
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border">History</legend>
                    <table class="table-bordered" style="width:100%;font-size:10px" id="bets_log_table">
                        <thead><tr><th>Waktu</th><th>Oleh</th><th>Reason</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </fieldset>
            </div>
            <div class="modal-footer justify-content-end">
                <button id="btn_update_bets" type="button" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i></button>
            </div>
        </div>
    </div>
</div>
