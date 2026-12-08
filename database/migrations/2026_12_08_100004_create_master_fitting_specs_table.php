<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingSpecsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_specs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('size_id')->index();
            $table->unsignedBigInteger('symbol_id')->index();
            // dibiarkan null sampai QC mengisinya
            $table->decimal('min', 12, 4)->nullable();
            $table->decimal('toleransi', 12, 4)->nullable();
            $table->decimal('max', 12, 4)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['size_id', 'symbol_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_specs');
    }
}
