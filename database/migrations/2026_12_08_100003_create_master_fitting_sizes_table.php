<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingSizesTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_sizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_id')->index();
            // disimpan uppercase: 63, 8 X 6, 160 X 6", 2" X 63MM
            $table->string('size', 100);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['fitting_id', 'size']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_sizes');
    }
}
