<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('guard_name')->default('web');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained('roles')->nullOnDelete();
            $table->string('username')->unique()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->unsignedInteger('tahun_aktif')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('tahun_aktif');
        });

        Schema::create('bidang_wilayah_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_pengawasans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_kerugians', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('temuans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kelompok');
            $table->string('deskripsi_kelompok');
            $table->string('kode_sub_kelompok');
            $table->string('deskripsi_sub_kelompok');
            $table->string('kode_jenis');
            $table->text('deskripsi_jenis');
            $table->timestamps();

            $table->unique(['kode_kelompok', 'kode_sub_kelompok', 'kode_jenis']);
        });

        Schema::create('opds', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('kode_status')->unique();
            $table->string('jenis_status');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rekomendasis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_rekomendasi')->unique();
            $table->text('uraian');
            $table->timestamps();
        });

        Schema::create('panduans', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('url')->nullable();
            $table->longText('isi_panduan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['username', 'phone', 'tahun_aktif', 'is_active']);
        });

        Schema::dropIfExists('panduans');
        Schema::dropIfExists('rekomendasis');
        Schema::dropIfExists('jenis_statuses');
        Schema::dropIfExists('opds');
        Schema::dropIfExists('temuans');
        Schema::dropIfExists('jenis_kerugians');
        Schema::dropIfExists('jenis_pengawasans');
        Schema::dropIfExists('bidang_wilayah_kerjas');
        Schema::dropIfExists('roles');
    }
};
