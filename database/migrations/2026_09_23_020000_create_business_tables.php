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
        Schema::create('lhp_inspektorats', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_lhp');
            $table->date('tanggal_lhp');
            $table->string('judul_laporan');
            $table->unsignedSmallInteger('tahun_pemeriksaan');
            $table->decimal('pagu_anggaran', 18, 2)->default(0);
            $table->unsignedSmallInteger('tahun_anggaran_diawasi');
            $table->foreignId('bidang_wilayah_kerja_id')->nullable()->constrained('bidang_wilayah_kerjas')->nullOnDelete();
            $table->foreignId('jenis_pengawasan_id')->nullable()->constrained('jenis_pengawasans')->nullOnDelete();
            $table->unsignedInteger('jumlah_laporan')->default(0);
            $table->foreignId('opd_id')->nullable()->constrained('opds')->nullOnDelete();
            $table->string('judul_temuan');
            $table->foreignId('temuan_id')->nullable()->constrained('temuans')->nullOnDelete();
            $table->decimal('nilai_temuan', 18, 2)->default(0);
            $table->text('uraian_ringkas_penyebab')->nullable();
            $table->unsignedInteger('jumlah_rekomendasi')->default(0);
            $table->unsignedInteger('jumlah_selesai')->default(0);
            $table->unsignedInteger('jumlah_dalam_proses')->default(0);
            $table->unsignedInteger('jumlah_belum_ditindaklanjuti')->default(0);
            $table->unsignedInteger('jumlah_tidak_dapat_ditindaklanjuti')->default(0);
            $table->unsignedInteger('jumlah_sisa')->default(0);
            $table->string('nomor_st');
            $table->date('tanggal_st');
            $table->string('status')->default('draft');
            $table->text('keterangan_validasi')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_inspektorat_id')->constrained('lhp_inspektorats')->cascadeOnDelete();
            $table->text('uraian_rekomendasi');
            $table->foreignId('rekomendasi_id')->nullable()->constrained('rekomendasis')->nullOnDelete();
            $table->foreignId('jenis_status_id')->nullable()->constrained('jenis_statuses')->nullOnDelete();
            $table->foreignId('jenis_kerugian_id')->nullable()->constrained('jenis_kerugians')->nullOnDelete();
            $table->string('dokumen_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lhp_inspektorat_rencana_aksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_inspektorat_id')->constrained('lhp_inspektorats')->cascadeOnDelete();
            $table->text('keterangan');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lhp_inspektorat_tpgrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_inspektorat_rekomendasi_id')->constrained('lhp_inspektorat_rekomendasis')->cascadeOnDelete();
            $table->string('nama');
            $table->decimal('nilai', 18, 2)->default(0);
            $table->decimal('ditarik', 18, 2)->default(0);
            $table->date('tgl_sts')->nullable();
            $table->decimal('sisa', 18, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lhp_bpk_ris', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_st');
            $table->date('tanggal_st');
            $table->date('tanggal_mulai_st');
            $table->date('tanggal_berakhir_st');
            $table->string('perihal_surat_tugas');
            $table->string('penanggung_jawab')->nullable();
            $table->string('pengendali_teknis')->nullable();
            $table->string('ketua_tim')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lhp_bpk_ri_anggotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_id')->constrained('lhp_bpk_ris')->cascadeOnDelete();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('lhp_bpk_ri_lhps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_id')->constrained('lhp_bpk_ris')->cascadeOnDelete();
            $table->string('nomor_lhp');
            $table->date('tanggal_lhp');
            $table->foreignId('opd_id')->nullable()->constrained('opds')->nullOnDelete();
            $table->string('judul_laporan')->nullable();
            $table->unsignedSmallInteger('tahun_pemeriksaan')->nullable();
            $table->timestamps();
        });

        Schema::create('lhp_bpk_ri_sub_objeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_lhp_id')->constrained('lhp_bpk_ri_lhps')->cascadeOnDelete();
            $table->string('nama_sub_objek');
            $table->timestamps();
        });

        Schema::create('lhp_bpk_ri_sub_objek_temuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_sub_objek_id')->constrained('lhp_bpk_ri_sub_objeks')->cascadeOnDelete();
            $table->string('judul_temuan');
            $table->decimal('nilai_temuan', 18, 2)->default(0);
            $table->string('paket_pekerjaan')->nullable();
            $table->timestamps();
        });

        Schema::create('lhp_bpk_ri_temuan_rekomendasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_sub_objek_temuan_id')->constrained('lhp_bpk_ri_sub_objek_temuans')->cascadeOnDelete();
            $table->text('uraian_rekomendasi');
            $table->text('rencana_aksi')->nullable();
            $table->string('waktu_pelaksanaan')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('lhp_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('lhp_type');
            $table->unsignedBigInteger('lhp_id');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('validation_status')->default('menunggu_validasi');
            $table->text('keterangan')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['lhp_type', 'lhp_id'], 'lhp_submissions_lhp_index');
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');
            $table->string('document_type')->nullable();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->string('disk')->default('local');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id'], 'documents_documentable_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('lhp_submissions');
        Schema::dropIfExists('lhp_bpk_ri_temuan_rekomendasis');
        Schema::dropIfExists('lhp_bpk_ri_sub_objek_temuans');
        Schema::dropIfExists('lhp_bpk_ri_sub_objeks');
        Schema::dropIfExists('lhp_bpk_ri_lhps');
        Schema::dropIfExists('lhp_bpk_ri_anggotas');
        Schema::dropIfExists('lhp_bpk_ris');
        Schema::dropIfExists('lhp_inspektorat_tpgrs');
        Schema::dropIfExists('lhp_inspektorat_rencana_aksi');
        Schema::dropIfExists('lhp_inspektorat_rekomendasis');
        Schema::dropIfExists('lhp_inspektorats');
    }
};
