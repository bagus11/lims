<?php

namespace App\Models\Transaction\Inspection;

use App\Models\Master\Machine;
use App\Models\Master\MasterProduct;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InspectionGoodsBetsLog extends Model
{
    protected $table = 'inspection_goods_bets_logs';
    protected $guarded = [];

    public function productRelation() { return $this->hasOne(MasterProduct::class, 'id', 'product_id'); }
    public function machineRelation() { return $this->hasOne(Machine::class, 'id', 'machine_id'); }
    public function inspectorRelation() { return $this->hasOne(User::class, 'id', 'inspector'); }
    public function userRelation() { return $this->hasOne(User::class, 'id', 'user_id'); }
    public function creatorRelation() { return $this->hasOne(User::class, 'id', 'creator'); }
    public function detailRelation() { return $this->hasOne(InspectionGoodsDetail::class, 'detail_inspection_code', 'inspection_detail'); }
    public function headerRelation() { return $this->hasOne(\App\Models\Transaction\Insspection\InspectionGood::class, 'inspection_code', 'inspection_header'); }
}
