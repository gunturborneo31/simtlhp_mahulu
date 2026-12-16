<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Panduan: "Hak Akses" (role yang dapat melihat), manual p68-69.
     * LHP BPK RI: "Obyek Pemeriksaan" pada Surat Tugas, manual p36.
     */
    public function up(): void
    {
        Schema::table('panduans', function (Blueprint $table) {
            $table->json('hak_akses')->nullable()->after('url');
        });

        Schema::table('lhp_bpk_ris', function (Blueprint $table) {
            $table->string('objek_pemeriksaan')->nullable()->after('perihal_surat_tugas');
        });
    }

    public function down(): void
    {
        Schema::table('panduans', function (Blueprint $table) {
            $table->dropColumn('hak_akses');
        });

        Schema::table('lhp_bpk_ris', function (Blueprint $table) {
            $table->dropColumn('objek_pemeriksaan');
        });
    }
};
