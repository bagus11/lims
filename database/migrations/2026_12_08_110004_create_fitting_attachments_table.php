<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lampiran gambar untuk inspeksi fitting: gambar teknik per jenis fitting
 * dan foto/berkas pendukung per entry. Mengikuti pola resales_attachments —
 * isi berkas base64 di tabel terpisah supaya query daftar tidak ikut
 * menarik berkasnya, dan tetap ada setelah container dibangun ulang.
 */
class CreateFittingAttachmentsTable extends Migration
{
    public function up()
    {
        Schema::create('fitting_attachments', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 20);   // fitting | entry
            $table->string('owner_key', 100);   // id master jenis, atau inspection_sub_detail
            $table->string('kind', 30);         // drawing | photo
            $table->string('file_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size')->default(0);
            $table->longText('content');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['owner_type', 'owner_key', 'kind'], 'fitting_attachments_owner_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('fitting_attachments');
    }
}
