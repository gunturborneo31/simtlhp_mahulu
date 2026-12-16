<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Setoran susulan (ditambahkan setelah LHP disetujui) diverifikasi sendiri per setoran.
     * Setoran lama/bagian LHP utama memiliki status_validasi null (ikut validasi LHP).
     */
    public function up(): void
    {
        Schema::table('lhp_inspektorat_penanggung_jawab_setorans', function (Blueprint $table) {
            $table->string('status_validasi', 30)->nullable()->after('nilai_selesai');
            $table->text('keterangan_validasi')->nullable()->after('status_validasi');
            $table->foreignId('diajukan_oleh')->nullable()->after('keterangan_validasi')->constrained('users')->nullOnDelete();
            $table->timestamp('diajukan_at')->nullable()->after('diajukan_oleh');
            $table->foreignId('divalidasi_oleh')->nullable()->after('diajukan_at')->constrained('users')->nullOnDelete();
            $table->timestamp('divalidasi_at')->nullable()->after('divalidasi_oleh');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lhp_inspektorat_penanggung_jawab_setorans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('divalidasi_oleh');
            $table->dropConstrainedForeignId('diajukan_oleh');
            $table->dropColumn(['status_validasi', 'keterangan_validasi', 'diajukan_at', 'divalidasi_at']);
        });
    }
};
