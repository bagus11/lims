<?php

namespace App\Models\Transaction\Inspection\Fitting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InspectionGoodsFittingValue extends Model
{
    use HasFactory;

    protected $table = 'inspection_goods_fitting_values';
    protected $guarded = [];
    protected $casts = [
        'sample_no' => 'integer',
        'order_snapshot' => 'integer',
    ];

    function entryRelation()
    {
        return $this->hasOne(InspectionGoodsFitting::class, 'id', 'fitting_entry_id');
    }
}
