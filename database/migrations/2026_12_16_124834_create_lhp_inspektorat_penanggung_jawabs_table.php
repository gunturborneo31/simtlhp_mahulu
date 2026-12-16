<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar penanggung jawab per temuan beserta nilai temuan, nilai selesai/setoran, dan nilai belum tanggungannya.
     */
    public function up(): void
    {
        Schema::create('lhp_inspektorat_penanggung_jawabs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_inspektorat_temuan_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->decimal('nilai_temuan', 18, 2)->default(0);
            $table->decimal('nilai_selesai', 18, 2)->default(0);
            $table->decimal('nilai_belum', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lhp_inspektorat_penanggung_jawabs');
    }
};
