<?php

namespace App\Models\Transaction\Inspection\Fitting;

use App\Models\Master\MasterFitting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InspectionGoodsFitting extends Model
{
    use HasFactory;

    protected $table = 'inspection_goods_fittings';
    protected $guarded = [];

    function valuesRelation()
    {
        return $this->hasMany(InspectionGoodsFittingValue::class, 'fitting_entry_id', 'id');
    }

    function fittingRelation()
    {
        return $this->hasOne(MasterFitting::class, 'id', 'fitting_id');
    }

    function inspectorRelation()
    {
        return $this->hasOne(User::class, 'id', 'inspector');
    }

    function userRelation()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
