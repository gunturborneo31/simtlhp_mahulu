<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom "Jml" Matriks Pemantauan Tindak Lanjut BPK yang diisi manual:
     * jumlah temuan (kolom 3), jumlah rekomendasi (kolom 6) dan jumlah hasil
     * pemantauan per status (kolom 9/11/13/15).
     */
    public function up(): void
    {
        Schema::table('lhp_bpk_ri_sub_objek_temuans', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_temuan')->default(1)->after('judul_temuan');
        });

        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_rekomendasi')->default(1)->after('uraian_rekomendasi');
            $table->unsignedInteger('jml_sesuai')->default(0)->after('tindak_lanjut');
            $table->unsignedInteger('jml_belum_sesuai')->default(0)->after('nilai_sesuai');
            $table->unsignedInteger('jml_belum_ditindaklanjuti')->default(0)->after('nilai_belum_sesuai');
            $table->unsignedInteger('jml_tddas')->default(0)->after('nilai_belum_ditindaklanjuti');
        });
    }

    public function down(): void
    {
        Schema::table('lhp_bpk_ri_sub_objek_temuans', function (Blueprint $table) {
            $table->dropColumn('jumlah_temuan');
        });

        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->dropColumn(['jumlah_rekomendasi', 'jml_sesuai', 'jml_belum_sesuai', 'jml_belum_ditindaklanjuti', 'jml_tddas']);
        });
    }
};
