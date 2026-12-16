<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nominal (Rp) tindak lanjut LHP Inspektorat yang diinput manual di form:
     * Selesai, Dalam Proses, dan Belum Ditindaklanjuti.
     */
    public function up(): void
    {
        Schema::table('lhp_inspektorats', function (Blueprint $table) {
            $table->decimal('nilai_selesai', 18, 2)->default(0)->after('jumlah_sisa');
            $table->decimal('nilai_dalam_proses', 18, 2)->default(0)->after('nilai_selesai');
            $table->decimal('nilai_belum_ditindaklanjuti', 18, 2)->default(0)->after('nilai_dalam_proses');
        });
    }

    public function down(): void
    {
        Schema::table('lhp_inspektorats', function (Blueprint $table) {
            $table->dropColumn(['nilai_selesai', 'nilai_dalam_proses', 'nilai_belum_ditindaklanjuti']);
        });
    }
};
