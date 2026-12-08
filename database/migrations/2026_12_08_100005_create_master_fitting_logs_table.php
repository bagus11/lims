<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterFittingLogsTable extends Migration
{
    public function up()
    {
        Schema::create('master_fitting_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_id')->index();
            // fitting | symbol | size | spec
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id')->nullable();
            // contoh: "TS SOCKET > 63 > D"
            $table->string('target_label');
            // create | update | delete | import
            $table->string('action', 20);
            $table->string('field', 60)->nullable();
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_fitting_logs');
    }
}
