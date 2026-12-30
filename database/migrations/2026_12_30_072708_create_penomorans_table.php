<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Register penomoran LHP & NHP, tautannya ke LHP Inspektorat, dan peran Petugas Penomoran.
     */
    public function up(): void
    {
        Schema::create('penomorans', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_dokumen', 3);
            $table->string('kode_jenis', 3);
            $table->string('judul');
            $table->foreignId('opd_id')->nullable()->constrained('opds')->nullOnDelete();
            $table->string('nomor_st');
            $table->date('tanggal_st');
            $table->string('status')->default('menunggu')->index();
            $table->text('catatan')->nullable();
            $table->unsignedInteger('tahun')->nullable();
            $table->unsignedInteger('nomor_urut')->nullable();
            $table->string('nomor')->nullable()->unique();
            $table->date('tanggal_terbit')->nullable();
            $table->date('tanggal_diserahkan')->nullable();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditetapkan_at')->nullable();
            $table->timestamps();
            $table->unique(['jenis_dokumen', 'tahun', 'nomor_urut']);
        });

        Schema::table('lhp_inspektorats', function (Blueprint $table) {
            $table->foreignId('penomoran_id')->nullable()->unique()->constrained('penomorans')->restrictOnDelete();
        });

        // Aplikasi yang sudah berjalan tidak menjalankan RoleSeeder lagi.
        if (DB::table('roles')->exists()) {
            DB::table('roles')->insertOrIgnore([
                'name' => 'Petugas Penomoran',
                'description' => 'Akses untuk memeriksa pengajuan dan menetapkan nomor LHP & NHP',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lhp_inspektorats', function (Blueprint $table) {
            $table->dropForeign(['penomoran_id']);
            $table->dropUnique(['penomoran_id']);
            $table->dropColumn('penomoran_id');
        });

        Schema::dropIfExists('penomorans');
    }
};
