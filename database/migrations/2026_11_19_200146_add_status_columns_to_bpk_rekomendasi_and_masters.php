<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rekomendasi BPK: nilai, status tindak lanjut & uraian tindak lanjut entitas
     * (kolom laporan Matrik Temuan 2.2, DRTLHP & Rekapitulasi BPK, manual p35/p45/p46).
     * Master Temuan & Rekomendasi: status Aktif/Nonaktif seperti master lain.
     */
    public function up(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->decimal('nilai_rekomendasi', 18, 2)->default(0)->after('uraian_rekomendasi');
            $table->string('status')->default('belum_ditindaklanjuti')->after('nilai_rekomendasi');
            $table->text('tindak_lanjut')->nullable()->after('status');
        });

        foreach (['temuans', 'rekomendasis'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->dropColumn(['nilai_rekomendasi', 'status', 'tindak_lanjut']);
        });

        foreach (['temuans', 'rekomendasis'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
