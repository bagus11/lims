<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInspectionGoodsFittingsTable extends Migration
{
    public function up()
    {
        Schema::create('inspection_goods_fittings', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_header');
            $table->string('inspection_detail');
            $table->string('inspection_sub_detail');
            $table->integer('shift');
            $table->unsignedBigInteger('fitting_id');
            $table->unsignedBigInteger('size_id')->nullable();
            // nama jenis & ukuran disalin supaya entry lama tetap terbaca
            // walau master diubah atau dinonaktifkan
            $table->string('jenis_snapshot');
            $table->string('size_snapshot')->nullable();
            $table->string('qty', 50)->nullable();
            $table->string('standard', 100)->nullable();
            $table->string('no_pp', 100)->nullable();
            $table->string('customer')->nullable();
            $table->integer('inspector')->nullable();
            $table->time('time')->nullable();
            $table->integer('machine_id')->nullable();
            $table->text('remark')->nullable();
            $table->integer('status')->default(0);
            $table->integer('user_id');
            $table->timestamps();

            $table->index('inspection_detail');
        });
    }

    public function down()
    {
        Schema::dropIfExists('inspection_goods_fittings');
    }
}
