<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fittings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name');
            // berapa kali satu entry diukur; lembar QC memakai 5
            $table->unsignedSmallInteger('measurement_count')->default(5);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fittings');
    }
}
