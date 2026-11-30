<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInspectionGoodsBetsLogsTable extends Migration
{
    public function up()
    {
        Schema::create('inspection_goods_bets_logs', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_header');
            $table->string('inspection_detail');
            $table->string('inspection_sub_detail');
            $table->integer('shift');
            $table->tinyInteger('type'); // 1 = Bell End, 2 = TS End
            $table->integer('product_id');
            $table->integer('machine_id');
            $table->integer('inspector')->nullable();
            $table->integer('user_id');
            $table->float('length_of_pipe')->nullable();
            $table->text('remark')->nullable();
            $table->integer('status')->default(0);
            $table->integer('creator')->nullable();
            // snapshot spec saat input — kebal perubahan master
            foreach (['p1_min', 'p1_max', 'p2_min', 'p2_max', 'p3_min', 'p3_max'] as $col) {
                $table->string($col)->nullable();
            }
            foreach ([
                'p1_r1_1', 'p1_r1_2', 'p1_r1_3', 'p1_r2_1', 'p1_r2_2', 'p1_r2_3',
                'p2_r1_1', 'p2_r1_2', 'p2_r1_3', 'p2_r2_1', 'p2_r2_2', 'p2_r2_3',
                'p3_1', 'p3_2', 'p3_3',
            ] as $col) {
                $table->float($col)->nullable();
            }
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('inspection_goods_bets_logs');
    }
}
