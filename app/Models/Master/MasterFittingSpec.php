<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingSpec extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_specs';
    protected $guarded = [];

    function sizeRelation()
    {
        return $this->hasOne(MasterFittingSize::class, 'id', 'size_id');
    }

    function symbolRelation()
    {
        return $this->hasOne(MasterFittingSymbol::class, 'id', 'symbol_id');
    }
}
