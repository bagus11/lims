<?php

namespace App\Models\Transaction\Inspection\Fitting;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InspectionGoodsFittingLog extends Model
{
    use HasFactory;

    protected $table = 'inspection_goods_fittings_logs';
    protected $guarded = [];

    function creatorRelation()
    {
        return $this->hasOne(User::class, 'id', 'creator');
    }
}
