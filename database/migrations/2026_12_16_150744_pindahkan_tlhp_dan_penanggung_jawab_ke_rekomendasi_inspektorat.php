<?php

use App\Models\Document;
use App\Models\LhpInspektoratRekomendasi;
use App\Models\LhpInspektoratTemuan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penanggung jawab dan "Upload TLHP" kini milik setiap rekomendasi (sebelumnya milik temuan).
 * Data lama dipindahkan ke rekomendasi pertama temuannya; temuan tanpa rekomendasi dibiarkan apa adanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lhp_inspektorat_penanggung_jawabs', function (Blueprint $table) {
            $table->foreignId('lhp_inspektorat_rekomendasi_id')->nullable()->after('lhp_inspektorat_temuan_id')
                ->constrained('lhp_inspektorat_rekomendasis')->cascadeOnDelete();
        });

        $rekomendasiPertama = DB::table('lhp_inspektorat_rekomendasis')
            ->selectRaw('lhp_inspektorat_temuan_id, MIN(id) as id')
            ->groupBy('lhp_inspektorat_temuan_id')
            ->pluck('id', 'lhp_inspektorat_temuan_id');

        foreach ($rekomendasiPertama as $idTemuan => $idRekomendasi) {
            DB::table('lhp_inspektorat_penanggung_jawabs')
                ->where('lhp_inspektorat_temuan_id', $idTemuan)
                ->update(['lhp_inspektorat_rekomendasi_id' => $idRekomendasi]);

            DB::table('documents')
                ->where('document_type', Document::JENIS_TLHP)
                ->where('documentable_type', (new LhpInspektoratTemuan)->getMorphClass())
                ->where('documentable_id', $idTemuan)
                ->update(['documentable_type' => (new LhpInspektoratRekomendasi)->getMorphClass(), 'documentable_id' => $idRekomendasi]);
        }
    }

    public function down(): void
    {
        $temuanRekomendasi = DB::table('lhp_inspektorat_rekomendasis')->pluck('lhp_inspektorat_temuan_id', 'id');

        DB::table('documents')
            ->where('document_type', Document::JENIS_TLHP)
            ->where('documentable_type', (new LhpInspektoratRekomendasi)->getMorphClass())
            ->get(['id', 'documentable_id'])
            ->each(fn (object $berkas) => DB::table('documents')->where('id', $berkas->id)->update([
                'documentable_type' => (new LhpInspektoratTemuan)->getMorphClass(),
                'documentable_id' => $temuanRekomendasi[$berkas->documentable_id],
            ]));

        Schema::table('lhp_inspektorat_penanggung_jawabs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lhp_inspektorat_rekomendasi_id');
        });
    }
};
