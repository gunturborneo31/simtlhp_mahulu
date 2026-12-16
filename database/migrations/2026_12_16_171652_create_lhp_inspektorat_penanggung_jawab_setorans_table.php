<?php

use App\Models\Document;
use App\Models\LhpInspektoratPenanggungJawab;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lhp_inspektorat_penanggung_jawab_setorans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhp_inspektorat_penanggung_jawab_id')
                ->constrained('lhp_inspektorat_penanggung_jawabs')
                ->cascadeOnDelete();
            $table->decimal('nilai_selesai', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('lhp_inspektorat_penanggung_jawab_setoran_id')
                ->nullable()
                ->constrained('lhp_inspektorat_penanggung_jawab_setorans')
                ->nullOnDelete();
        });

        DB::table('lhp_inspektorat_penanggung_jawabs')
            ->orderBy('id')
            ->chunkById(100, function (Collection $penanggungJawabs): void {
                foreach ($penanggungJawabs as $penanggungJawab) {
                    $now = now();
                    $setoranId = DB::table('lhp_inspektorat_penanggung_jawab_setorans')->insertGetId([
                        'lhp_inspektorat_penanggung_jawab_id' => $penanggungJawab->id,
                        'nilai_selesai' => $penanggungJawab->nilai_selesai,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('documents')
                        ->where('documentable_type', LhpInspektoratPenanggungJawab::class)
                        ->where('documentable_id', $penanggungJawab->id)
                        ->where('document_type', Document::JENIS_PENANGGUNG_JAWAB)
                        ->whereNull('lhp_inspektorat_penanggung_jawab_setoran_id')
                        ->update(['lhp_inspektorat_penanggung_jawab_setoran_id' => $setoranId]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lhp_inspektorat_penanggung_jawab_setoran_id');
        });

        Schema::dropIfExists('lhp_inspektorat_penanggung_jawab_setorans');
    }
};
