<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingSymbol extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_symbols';
    protected $guarded = [];
    protected $casts = [
        'order' => 'integer',
        'status' => 'integer',
    ];

    function fittingRelation()
    {
        return $this->hasOne(MasterFitting::class, 'id', 'fitting_id');
    }
}
