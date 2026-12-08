<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInspectionGoodsFittingsLogsTable extends Migration
{
    public function up()
    {
        Schema::create('inspection_goods_fittings_logs', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_sub_detail')->index();
            $table->string('inspection_detail');
            $table->string('jenis_snapshot');
            $table->string('size_snapshot')->nullable();
            // isi entry saat itu, disimpan apa adanya untuk penelusuran
            $table->longText('payload')->nullable();
            $table->text('reason')->nullable();
            $table->integer('creator');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('inspection_goods_fittings_logs');
    }
}
