<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInspectionGoodsFittingValuesTable extends Migration
{
    public function up()
    {
        Schema::create('inspection_goods_fitting_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fitting_entry_id')->index();
            $table->unsignedBigInteger('symbol_id');
            $table->string('symbol_snapshot', 50);
            $table->unsignedSmallInteger('order_snapshot')->default(1);
            $table->string('uom_snapshot', 20)->nullable();
            // spec BOLEH kosong: data QC masih berupa PDF, master spec
            // belum terisi. Kalau kosong, nilai tidak dinilai otomatis.
            $table->decimal('min_snapshot', 12, 4)->nullable();
            $table->decimal('toleransi_snapshot', 12, 4)->nullable();
            $table->decimal('max_snapshot', 12, 4)->nullable();
            $table->unsignedSmallInteger('sample_no');
            $table->decimal('value', 12, 4)->nullable();
            $table->timestamps();

            $table->unique(['fitting_entry_id', 'symbol_id', 'sample_no'], 'fitting_value_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('inspection_goods_fitting_values');
    }
}
