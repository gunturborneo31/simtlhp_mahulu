<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal penyetoran ke kas daerah (untuk Daftar Kerugian: kolom Tgl Setor dan Semester).
     */
    public function up(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->date('tanggal_setor')->nullable()->after('nilai_penyetoran');
        });
    }

    public function down(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->dropColumn('tanggal_setor');
        });
    }
};
