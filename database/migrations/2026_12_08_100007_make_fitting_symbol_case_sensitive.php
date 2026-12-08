<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Di lembar QC huruf besar dan kecil adalah dimensi BERBEDA: D (diameter
 * luar) vs d (diameter dalam), T (tebal badan) vs t (tebal socket). Dengan
 * collation default MySQL, indeks unik (fitting_id, symbol) menganggap
 * keduanya sama sehingga simbol kedua hilang tanpa pesan apa pun — 61 dari
 * 535 simbol pada lembar QC terdampak.
 */
class MakeFittingSymbolCaseSensitive extends Migration
{
    public function up()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE master_fitting_symbols MODIFY symbol VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL');
    }

    public function down()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE master_fitting_symbols MODIFY symbol VARCHAR(50) NOT NULL');
    }
}
