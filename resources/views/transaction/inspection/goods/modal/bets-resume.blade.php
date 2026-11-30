<div class="modal fade" id="betsResumeModal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-mainCore"><b style="font-size: 12px">Resume Bell End / TS End</b>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body p-0">
                <div class="row mx-2">
                    <div class="col-4 mt-2"><p>Bulan</p></div>
                    <div class="col-8"><input type="month" id="bets_resume_month" class="form-control" value="{{ date('Y-m') }}"></div>
                    <div class="col-4 mt-2"><p>Office</p></div>
                    <div class="col-8"><select id="bets_resume_office" class="form-control"></select></div>
                </div>
                <div class="row mx-2 mb-2 d-flex justify-content-end">
                    <button id="btn_export_bets_resume" type="button" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>
