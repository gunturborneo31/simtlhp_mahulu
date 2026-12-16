<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * OPD yang bertanggung jawab menindaklanjuti tiap rekomendasi BPK
     * (satu temuan bisa ditujukan ke beberapa perangkat daerah).
     */
    public function up(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->foreignId('opd_id')->nullable()->after('nilai_rekomendasi')->constrained('opds')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opd_id');
        });
    }
};
