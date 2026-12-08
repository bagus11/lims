<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingSymbolsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_symbols', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_id')->index();
            // simbol apa adanya dari lembar QC: D, L1, "d x n", t1
            $table->string('symbol', 50);
            $table->unsignedSmallInteger('order')->default(1);
            $table->string('uom', 20)->default('mm');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['fitting_id', 'symbol']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_symbols');
    }
}
