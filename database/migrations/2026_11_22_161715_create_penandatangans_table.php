<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Penandatangan: pejabat yang tampil pada blok tanda tangan di bawah setiap laporan
     * (kiri = "Mengetahui,", kanan = pembuat laporan), mengikuti format Excel Inspektorat.
     */
    public function up(): void
    {
        Schema::create('penandatangans', function (Blueprint $table) {
            $table->id();
            $table->string('posisi');
            $table->string('keterangan_atas')->nullable();
            $table->string('jabatan');
            $table->string('nama');
            $table->string('nip')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penandatangans');
    }
};
