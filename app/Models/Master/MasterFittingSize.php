<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingSize extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_sizes';
    protected $guarded = [];
    protected $casts = ['status' => 'integer'];

    function fittingRelation()
    {
        return $this->hasOne(MasterFitting::class, 'id', 'fitting_id');
    }

    function specsRelation()
    {
        return $this->hasMany(MasterFittingSpec::class, 'size_id', 'id');
    }
}
