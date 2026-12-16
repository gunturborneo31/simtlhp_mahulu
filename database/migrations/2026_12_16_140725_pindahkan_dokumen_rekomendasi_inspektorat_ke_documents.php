<?php

use App\Models\Document;
use App\Models\LhpInspektoratRekomendasi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Dokumen rekomendasi Inspektorat kini boleh lebih dari satu (tabel documents, jenis "rekomendasi").
     * Satu dokumen lama per rekomendasi (kolom dokumen_path) dipindahkan ke tabel documents;
     * file fisiknya tidak dipindah. Kolom dokumen_path dibiarkan ada (kosong) untuk rollback.
     */
    public function up(): void
    {
        $tipe = (new LhpInspektoratRekomendasi)->getMorphClass();

        DB::table('lhp_inspektorat_rekomendasis')->whereNotNull('dokumen_path')->orderBy('id')->each(function (object $baris) use ($tipe): void {
            DB::table('documents')->insert([
                'documentable_type' => $tipe,
                'documentable_id' => $baris->id,
                'document_type' => Document::JENIS_REKOMENDASI,
                'file_name' => basename($baris->dokumen_path),
                'file_path' => $baris->dokumen_path,
                'mime_type' => Storage::exists($baris->dokumen_path) ? Storage::mimeType($baris->dokumen_path) : null,
                'file_size' => Storage::exists($baris->dokumen_path) ? Storage::size($baris->dokumen_path) : null,
                'disk' => 'local',
                'created_by' => $baris->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('lhp_inspektorat_rekomendasis')->where('id', $baris->id)->update(['dokumen_path' => null]);
        });
    }

    /**
     * Mengembalikan dokumen pertama tiap rekomendasi ke kolom dokumen_path. Baris documents jenis
     * "rekomendasi" dihapus (file fisiknya tetap ada), jadi dokumen kedua dst. tidak lagi tertaut.
     */
    public function down(): void
    {
        $tipe = (new LhpInspektoratRekomendasi)->getMorphClass();
        $dokumen = DB::table('documents')->where('documentable_type', $tipe)->where('document_type', Document::JENIS_REKOMENDASI);

        (clone $dokumen)->orderBy('id')->get()->groupBy('documentable_id')->each(function ($daftar, $idRekomendasi): void {
            DB::table('lhp_inspektorat_rekomendasis')->where('id', $idRekomendasi)->whereNull('dokumen_path')
                ->update(['dokumen_path' => $daftar->first()->file_path]);
        });

        $dokumen->delete();
    }
};
