<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai sesuai, setoran, tanggal setor, dan bukti dicatat per paket pekerjaan (Daftar Kerugian BPK RI).
     */
    public function up(): void
    {
        Schema::table('lhp_bpk_ri_rekomendasi_pakets', function (Blueprint $table) {
            $table->decimal('nilai_sesuai', 18, 2)->default(0);
            $table->decimal('nilai_setor', 18, 2)->default(0);
            $table->date('tanggal_setor')->nullable();
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('lhp_bpk_ri_rekomendasi_paket_id')
                ->nullable()
                ->constrained('lhp_bpk_ri_rekomendasi_pakets')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lhp_bpk_ri_rekomendasi_paket_id');
        });

        Schema::table('lhp_bpk_ri_rekomendasi_pakets', function (Blueprint $table) {
            $table->dropColumn(['nilai_sesuai', 'nilai_setor', 'tanggal_setor']);
        });
    }
};
