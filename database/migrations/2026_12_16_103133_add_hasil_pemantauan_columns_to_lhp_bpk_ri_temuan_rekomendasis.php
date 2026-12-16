<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom Matriks Pemantauan Tindak Lanjut BPK (Lampiran 1): nilai hasil pemantauan
     * per status (kolom 10/12/14/16), kesimpulan (kolom 17) dan nilai penyerahan aset
     * atau penyetoran uang ke kas negara/daerah (kolom 18).
     */
    public function up(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->decimal('nilai_sesuai', 18, 2)->default(0)->after('tindak_lanjut');
            $table->decimal('nilai_belum_sesuai', 18, 2)->default(0)->after('nilai_sesuai');
            $table->decimal('nilai_belum_ditindaklanjuti', 18, 2)->default(0)->after('nilai_belum_sesuai');
            $table->decimal('nilai_tddas', 18, 2)->default(0)->after('nilai_belum_ditindaklanjuti');
            $table->text('kesimpulan')->nullable()->after('nilai_tddas');
            $table->decimal('nilai_penyetoran', 18, 2)->default(0)->after('kesimpulan');
        });
    }

    public function down(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->dropColumn(['nilai_sesuai', 'nilai_belum_sesuai', 'nilai_belum_ditindaklanjuti', 'nilai_tddas', 'kesimpulan', 'nilai_penyetoran']);
        });
    }
};
