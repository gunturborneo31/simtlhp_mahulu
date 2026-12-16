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
        Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
            $table->string('jenis_rekomendasi')->default('uang')->after('uraian_rekomendasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
            $table->dropColumn('jenis_rekomendasi');
        });
    }
};
