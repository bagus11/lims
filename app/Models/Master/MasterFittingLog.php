<?php

namespace App\Models\Master;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterFittingLog extends Model
{
    use HasFactory;

    protected $table = 'master_fitting_logs';
    protected $guarded = [];

    function userRelation()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
