<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFitting extends Model
{
    use HasFactory;

    protected $table = 'master_fittings';
    protected $guarded = [];
    protected $casts = [
        'measurement_count' => 'integer',
        'status' => 'integer',
    ];

    function symbolsRelation()
    {
        return $this->hasMany(MasterFittingSymbol::class, 'fitting_id', 'id');
    }

    function sizesRelation()
    {
        return $this->hasMany(MasterFittingSize::class, 'fitting_id', 'id');
    }
}
