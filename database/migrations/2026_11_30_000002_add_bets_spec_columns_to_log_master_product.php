<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBetsSpecColumnsToLogMasterProduct extends Migration
{
    private $columns = [
        'min_be_d', 'toleransi_be_d', 'max_be_d',
        'min_be_exp', 'toleransi_be_exp', 'max_be_exp',
        'min_be_e', 'toleransi_be_e', 'max_be_e',
        'min_ts_d1', 'toleransi_ts_d1', 'max_ts_d1',
        'min_ts_d2', 'toleransi_ts_d2', 'max_ts_d2',
        'min_ts_l', 'toleransi_ts_l', 'max_ts_l',
    ];

    public function up()
    {
        Schema::table('log_master_product', function (Blueprint $table) {
            foreach ($this->columns as $col) {
                $table->string($col)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('log_master_product', function (Blueprint $table) {
            $table->dropColumn($this->columns);
        });
    }
}
