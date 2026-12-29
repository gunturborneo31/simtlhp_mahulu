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
        Schema::create('lhp_bpk_ri_rekomendasi_pakets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_temuan_rekomendasi_id')
                ->constrained('lhp_bpk_ri_temuan_rekomendasis')
                ->cascadeOnDelete();
            $table->string('nama_paket', 500);
            $table->string('nama_penyedia')->nullable();
            $table->decimal('nilai', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lhp_bpk_ri_rekomendasi_pakets');
    }
};
