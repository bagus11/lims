<div class="modal fade" id="addSubDetailInspection">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-mainCore p-0 my-2 mx-2">
                <div class="nav-wrapper p-0">
                    <ul class="nav nav-pills nav-fill flex-column flex-md-row" id="tabs-icons-text" role="tablist">
                        <li class="nav-item">
                            <a style="font-size: 12px !important" class="nav-link mb-sm-3 mb-md-0 active" id="tabs-icons-text-1-tab" data-toggle="tab" href="#tabs-icons-text-1" role="tab" aria-controls="tabs-icons-text-1" aria-selected="true"><i class="ni ni-sound-wave mr-2"></i>Inspection Item
                            </a>
                        </li>
                        <li class="nav-item">
                            <a style="font-size: 12px !important" class="nav-link mb-sm-3 mb-md-0" id="tabs-icons-text-2-tab" data-toggle="tab" href="#tabs-icons-text-2" role="tab" aria-controls="tabs-icons-text-2" aria-selected="false"><i class="ni ni-app mr-2"></i>Dimension</a>
                        </li>
                      
                    </ul>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0 mx-2">
                <input type="hidden" id="detail_inspection_code_id">
                <div class="tab-content" id="myTabContent">
                    <div class="tab-pane fade show active" id="tabs-icons-text-1" role="tabpanel" aria-labelledby="tabs-icons-text-1-tab">
                        <fieldset class="scheduler-border">
                            <legend class="scheduler-border">Tipe Inspeksi</legend>
                            <div class="row">
                                <div class="col-2 mt-2"><p>Tipe</p></div>
                                <div class="col-4">
                                    <select id="bets_type" class="form-control">
                                        <option value="">Pipa</option>
                                        <option value="1">Bell End</option>
                                        <option value="2">TS End</option>
                                        <option value="3">Fitting</option>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="scheduler-border">
                            <legend class="scheduler-border">General Inspection</legend>
                            <div class="row">
                                <div class="col-2 mt-2">
                                    <p>Inspector</p>
                                </div>
                                <div class="col-4">
                                    <select name="select_inspector" class="select2" id="select_inspector"></select>
                                    <input type="hidden" class="form-control" id="inspector">
                                    <span class="message_error inspector_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Time</p>
                                </div>
                                <div class="col-4">
                                    <input type="time" id="time" class="form-control"value="{{date('H:i:s')}}">
                                    <span class="message_error time_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Machine</p>
                                </div>
                                <div class="col-4">
                                    <select name="select_machine" class="select2" id="select_machine"></select>
                                    <input type="hidden" class="form-control" id="machine_id">
                                    <span class="message_error machine_id_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Product</p>
                                </div>
                                <div class="col-4">
                                    <select name="select_product" class="select2" id="select_product"></select>
                                    <input type="hidden" class="form-control" id="product">
                                    <span class="message_error product_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Manufacturing Order</p>
                               </div>
                               <div class="col-4">
                                <input type="text" class="form-control" id="manufacturing_code">
                                <span class="message_error manufacturing_code_error text-red block "></span>
                               </div>
                            </div>
                            <div class="row">
                                <div class="col-2 mt-2">
                                    <p>Length of Pipe</p>    
                                </div>  
                                <div class="col-4">
                                    <input type="number" id="length_of_pipe" class="form-control">
                                    <span class="message_error length_of_pipe_error text-red block "></span>
                                </div>
                            
                            </div>
                        </fieldset>
                        <fieldset class="scheduler-border" id="bets_fields" hidden>
                            <legend class="scheduler-border">Hasil Ukur Bell End / TS End</legend>
                            @foreach (['p1' => 2, 'p2' => 2, 'p3' => 1] as $param => $rowCount)
                                <div class="row">
                                    <div class="col-3 mt-2">
                                        <p><span class="bets_param_label" data-param="{{ $param }}"></span></p>
                                        <p class="text-muted" style="font-size:10px">Spec: <span id="bets_spec_{{ $param }}">-</span></p>
                                    </div>
                                    <div class="col-9">
                                        @for ($r = 1; $r <= $rowCount; $r++)
                                            <div class="row mb-1">
                                                <div class="col-2 mt-2"><p>{{ $param === 'p3' ? '(mm)' : $r . ' (mm)' }}</p></div>
                                                @for ($i = 1; $i <= 3; $i++)
                                                    <div class="col-3">
                                                        <input type="number" step="any" class="form-control bets_value" data-param="{{ $param }}"
                                                            id="bets_{{ $param }}{{ $param === 'p3' ? '' : '_r' . $r }}_{{ $i }}">
                                                    </div>
                                                @endfor
                                            </div>
                                        @endfor
                                    </div>
                                </div>
                            @endforeach
                            <div class="row">
                                <div class="col-2 mt-2"><p>Remark</p></div>
                                <div class="col-10">
                                    <textarea class="form-control" id="bets_remark" rows="2"></textarea>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="scheduler-border" id="fitting_fields" hidden>
                            <legend class="scheduler-border">Inspeksi Fitting</legend>
                            <div class="row">
                                <div class="col-2 mt-2"><p>Jenis Fitting</p></div>
                                <div class="col-4">
                                    <select id="fitting_jenis" class="form-control"></select>
                                    <span class="message_error fitting_id_error text-red block"></span>
                                </div>
                                <div class="col-2 mt-2"><p>Ukuran</p></div>
                                <div class="col-4">
                                    <select id="fitting_ukuran" class="form-control"></select>
                                    <input type="text" id="fitting_ukuran_text" class="form-control mt-1" placeholder="Ketik ukuran bila belum ada di daftar" hidden>
                                    <span class="message_error size_id_error text-red block"></span>
                                </div>

                                <div class="col-2 mt-2"><p>Jumlah</p></div>
                                <div class="col-4">
                                    <input type="text" id="fitting_qty" class="form-control">
                                </div>
                                <div class="col-2 mt-2"><p>Standard</p></div>
                                <div class="col-4">
                                    <input type="text" id="fitting_standard" class="form-control" placeholder="mis. SNI">
                                </div>

                                <div class="col-2 mt-2"><p>No. PP</p></div>
                                <div class="col-4">
                                    <input type="text" id="fitting_no_pp" class="form-control">
                                </div>
                                <div class="col-2 mt-2"><p>Customer</p></div>
                                <div class="col-4">
                                    <input type="text" id="fitting_customer" class="form-control">
                                </div>
                            </div>

                            <div class="row mt-2">
                                <div class="col-12">
                                    <p class="mb-1">Hasil Ukur</p>
                                    <div id="fitting_measure_grid">
                                        <p class="text-muted" style="font-size:10px">Pilih jenis fitting dulu.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-2">
                                <div class="col-2 mt-2"><p>Lampiran Gambar</p></div>
                                <div class="col-10">
                                    <input type="file" id="fitting_attachment_file" class="form-control-file" accept="image/png,image/jpeg,image/gif,image/webp">
                                    <p class="text-muted mb-0" style="font-size:10px">Opsional — gambar teknik atau foto hasil inspeksi, maks 5 MB. Diunggah setelah entry tersimpan.</p>
                                </div>
                            </div>

                            <div class="row mt-2">
                                <div class="col-2 mt-2"><p>Keterangan</p></div>
                                <div class="col-10">
                                    <textarea class="form-control" id="fitting_remark" rows="2"></textarea>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="scheduler-border p-0 mx-2">
                            <legend class="scheduler-border">Detail Inspection</legend>
                           
                            <div class="row">
                                <div class="col-2 mt-2">
                                    <p>Appearance of pipes</p>
                                </div>
                                <div class="col-4">
                                      <select id="select_appearance_of_pipe" class="select2">
                                        <option value="">Choose Condition</option>
                                        <option value="Ο">Ο</option>
                                        <option value="Δ">Δ</option>
                                        <option value="X">X</option>
                                      </select>
                                      <input type="hidden" class="form-control" id="appearance_of_pipe">
                                      <span class="message_error appearance_of_pipe_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Marking</p>
                                </div>
                                <div class="col-4">
                                      <select id="select_marking" class="select2">
                                        <option value="">Choose Condition</option>
                                        <option value="Ο">Ο</option>
                                        <option value="Δ">Δ</option>
                                        <option value="X">X</option>
                                      </select>
                                      <input type="hidden" class="form-control" id="marking">
                                      <span class="message_error marking_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Condition pipe of cut</p>
                                </div>
                                <div class="col-4">
                                      <select id="select_condition_pipe_of_cut" class="select2">
                                        <option value="">Choose Condition</option>
                                        <option value="Ο">Ο</option>
                                        <option value="Δ">Δ</option>
                                        <option value="X">X</option>
                                      </select>
                                      <input type="hidden" class="form-control" id="condition_pipe_of_cut">
                                      <span class="message_error condition_pipe_of_cut_error text-red block "></span>
                                      
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Angle pipe for spigot</p>
                                </div>
                                <div class="col-4">
                                      <select id="select_angle_pipe_of_spigot" class="select2">
                                        <option value="">Choose Condition</option>
                                        <option value="Ο">Ο</option>
                                        <option value="Δ">Δ</option>
                                        <option value="X">X</option>
                                      </select>
                                      <input type="hidden" class="form-control" id="angle_pipe_of_spigot">
                                      <span class="message_error angle_pipe_of_spigot_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Color of pipes</p>
                                </div>
                                <div class="col-4">
                                      <select id="select_color_of_pipes" class="select2">
                                        <option value="">Choose Condition</option>
                                        <option value="Ο">Ο</option>
                                        <option value="Δ">Δ</option>
                                        <option value="X">X</option>
                                      </select>
                                      <input type="hidden" class="form-control" id="color_of_pipes">
                                      <span class="message_error color_of_pipes_error text-red block "></span>
                                </div>
                            </div>
                        </fieldset>
                     </div>
                    <div class="tab-pane fade" id="tabs-icons-text-2" role="tabpanel" aria-labelledby="tabs-icons-text-2-tab"> 
                        <fieldset class="scheduler-border">
                            <legend class="scheduler-border">Material Inspection</legend>
                            <div class="row">
                                <div class="col-2 mt-2">
                                    <p>Material</p>
                                </div>
                                <div class="col-4">
                                    <select name="select_material" class="select2" id="select_material"></select>
                                    <input type="hidden" id="material" class="form-control">
                                    <span class="message_error material_error text-red block "></span>
                                </div>
                                <div class="col-2 mt-2">
                                    <p>Tape Diameter</p>
                                </div>
                                <div class="col-4">
                                    <input type="number" id="tape_diameter" class="form-control">
                                    <span class="message_error tape_diameter_error text-red block "></span>
                                </div>

                            </div>

                        </fieldset>
                        <fieldset class="scheduler-border">
                            <legend class="scheduler-border">Wall Thickness Dimension</legend>
                           
                            <div class="row">
                                <div class="col-1 mt-2">
                                    <p>1</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_1">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>2</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_2">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>3</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_3">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>4</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_4">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>5</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_5">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>6</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_6">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>7</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_7">
                                </div>
                                <div class="col-1 mt-2">
                                    <p>8</p>
                                </div>
                                <div class="col-2">
                                    <input type="number" class="form-control" id="wt_8">
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="scheduler-border">
                            <legend class="scheduler-border">Evaluation Spec</legend>
                            <div class="row">
                                <div class="col-2 mt-2">
                                    <p>Evaluation Spec</p>
                                </div>
                                <div class="col-4">
                                      <select name="select_evaluation_spec" id="select_evaluation_spec" class="select2">
                                        <option value="">Choose Condition</option>
                                        <option value="O">Ο</option>
                                        <option value="Δ">Δ</option>
                                        <option value="X">X</option>
                                      </select>
                                      <input type="hidden" class="form-control" id="evaluation_spec">
                                      <span class="message_error evaluation_spec_error text-red block "></span>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-2 mt-2">
                                    <p>Remark</p>
                                </div>
                                <div class="col-10">
                                    <textarea class="form-control" id="add_remark" rows="3"></textarea>
                                    <span  style="color:red;" class="message_error text-red block add_remark_error"></span>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-end">
                <button id="btn_save_sub_detail" type="button" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-check"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<style>
    /* Change the color of the active tab link to blue */

    #tabs-icons-text .nav-link.active {
        background-color: #179BAE !important;
        color: white !important;
        border-color: #179BAE !important;
    }
    #tabs-icons-text .nav-link {
        color: #179BAE !important;
    }

    /* Native select #bets_type sebelumnya terpotong tingginya; samakan dengan
       kontrol lain (select2/input) dan rapikan vertical alignment grid. */
    #addSubDetailInspection #bets_type {
        height: calc(2.75rem + 2px);
        line-height: 1.5;
        padding: .5rem .75rem;
        vertical-align: middle;
    }
    #addSubDetailInspection fieldset .row {
        align-items: center;
    }
    #addSubDetailInspection fieldset .row > [class^="col-"] > p,
    #addSubDetailInspection fieldset .row > [class*=" col-"] > p {
        margin-bottom: 0;
    }
    #addSubDetailInspection .form-control {
        height: calc(2.75rem + 2px);
    }
    #addSubDetailInspection textarea.form-control {
        height: auto;
    }

  </style>