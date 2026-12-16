<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * master_product sebelumnya tidak punya penanda aktif sama sekali, sehingga
 * produk yang sudah tidak diproduksi tidak bisa dipensiunkan — satu-satunya
 * cara menghilangkannya dari dropdown adalah menghapus barisnya, padahal
 * barisnya dipegang transaksi lama (FK RESTRICT dari laboratory_headers dan
 * laboratory_product_methods).
 *
 * Kolom status ditambahkan ke tabel produk DAN ke tabel lognya supaya
 * perubahan aktif/nonaktif ikut terekam di riwayat yang sudah ada.
 */
class AddStatusToMasterProduct extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('master_product', 'status')) {
            Schema::table('master_product', function (Blueprint $table) {
                $table->integer('status')->default(1);
            });
        }

        if (!Schema::hasColumn('log_master_product', 'status')) {
            Schema::table('log_master_product', function (Blueprint $table) {
                $table->integer('status')->default(1);
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('master_product', 'status')) {
            Schema::table('master_product', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasColumn('log_master_product', 'status')) {
            Schema::table('log_master_product', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
}
