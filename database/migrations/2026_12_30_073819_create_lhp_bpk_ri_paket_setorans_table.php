<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Setoran satu paket pekerjaan bisa dicicil: setiap setoran punya nilai dan tanggal sendiri.
     */
    public function up(): void
    {
        Schema::create('lhp_bpk_ri_paket_setorans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_bpk_ri_rekomendasi_paket_id')
                ->constrained('lhp_bpk_ri_rekomendasi_pakets')
                ->cascadeOnDelete();
            $table->decimal('nilai', 18, 2)->default(0);
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lhp_bpk_ri_paket_setorans');
    }
};
