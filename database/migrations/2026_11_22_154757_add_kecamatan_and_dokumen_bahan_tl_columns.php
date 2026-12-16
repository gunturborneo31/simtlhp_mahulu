<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom laporan Matrik Temuan Inspektorat (format "Daftar Temuan dan Tindak Lanjut Hasil Pemeriksaan"):
     * Kecamatan obyek pemeriksaan (master OPD) & Dokumen bahan tindak lanjut yang harus ada (per rekomendasi).
     */
    public function up(): void
    {
        Schema::table('opds', function (Blueprint $table) {
            $table->string('kecamatan')->nullable()->after('nama');
        });

        Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
            $table->text('dokumen_bahan_tl')->nullable()->after('uraian_rekomendasi');
        });
    }

    public function down(): void
    {
        Schema::table('opds', function (Blueprint $table) {
            $table->dropColumn('kecamatan');
        });

        Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
            $table->dropColumn('dokumen_bahan_tl');
        });
    }
};
