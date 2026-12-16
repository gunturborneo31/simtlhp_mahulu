<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rekap jumlah rekomendasi per status dan nominal tindak lanjut kini dicatat per temuan.
 * Kolom yang sama di lhp_inspektorats tetap ada sebagai total (penjumlahan seluruh temuannya).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const KOLOM_JUMLAH = [
        'jumlah_rekomendasi',
        'jumlah_selesai',
        'jumlah_dalam_proses',
        'jumlah_belum_ditindaklanjuti',
        'jumlah_tidak_dapat_ditindaklanjuti',
        'jumlah_sisa',
    ];

    /** @var list<string> */
    private const KOLOM_NILAI = [
        'nilai_selesai',
        'nilai_dalam_proses',
        'nilai_belum_ditindaklanjuti',
    ];

    public function up(): void
    {
        Schema::table('lhp_inspektorat_temuans', function (Blueprint $table) {
            foreach (self::KOLOM_JUMLAH as $kolom) {
                $table->unsignedInteger($kolom)->default(0);
            }
            foreach (self::KOLOM_NILAI as $kolom) {
                $table->decimal($kolom, 18, 2)->default(0);
            }
        });

        DB::transaction(function (): void {
            $this->hitungJumlahPerTemuan();
            $this->pindahkanNominalKeTemuanPertama();
        });
    }

    public function down(): void
    {
        Schema::table('lhp_inspektorat_temuans', function (Blueprint $table) {
            $table->dropColumn([...self::KOLOM_JUMLAH, ...self::KOLOM_NILAI]);
        });
    }

    private function hitungJumlahPerTemuan(): void
    {
        $perTemuan = DB::table('lhp_inspektorat_rekomendasis')
            ->join('jenis_statuses', 'jenis_statuses.id', '=', 'lhp_inspektorat_rekomendasis.jenis_status_id')
            ->whereNotNull('lhp_inspektorat_temuan_id')
            ->selectRaw('lhp_inspektorat_temuan_id, jenis_statuses.kode_status, COUNT(*) as total')
            ->groupBy('lhp_inspektorat_temuan_id', 'jenis_statuses.kode_status')
            ->get()
            ->groupBy('lhp_inspektorat_temuan_id');

        $totalPerTemuan = DB::table('lhp_inspektorat_rekomendasis')
            ->whereNotNull('lhp_inspektorat_temuan_id')
            ->selectRaw('lhp_inspektorat_temuan_id, COUNT(*) as total')
            ->groupBy('lhp_inspektorat_temuan_id')
            ->pluck('total', 'lhp_inspektorat_temuan_id');

        foreach ($totalPerTemuan as $temuanId => $total) {
            $kategori = $perTemuan->get($temuanId, collect())->pluck('total', 'kode_status');
            $jumlah = fn (string $kode): int => (int) ($kategori[$kode] ?? 0);

            DB::table('lhp_inspektorat_temuans')->where('id', $temuanId)->update([
                'jumlah_rekomendasi' => (int) $total,
                'jumlah_selesai' => $jumlah('S'),
                'jumlah_dalam_proses' => $jumlah('DP'),
                'jumlah_belum_ditindaklanjuti' => $jumlah('B'),
                'jumlah_tidak_dapat_ditindaklanjuti' => $jumlah('TDDAS'),
                'jumlah_sisa' => $jumlah('DP') + $jumlah('B'),
            ]);
        }
    }

    /**
     * Nominal lama hanya ada di tingkat LHP; diletakkan pada temuan pertama agar total LHP tidak berubah.
     */
    private function pindahkanNominalKeTemuanPertama(): void
    {
        $lhpBernominal = DB::table('lhp_inspektorats')
            ->whereRaw('nilai_selesai + nilai_dalam_proses + nilai_belum_ditindaklanjuti > 0')
            ->get(['id', ...self::KOLOM_NILAI]);

        foreach ($lhpBernominal as $lhp) {
            $temuanPertama = DB::table('lhp_inspektorat_temuans')->where('lhp_inspektorat_id', $lhp->id)->min('id');
            if ($temuanPertama === null) {
                continue;
            }

            DB::table('lhp_inspektorat_temuans')->where('id', $temuanPertama)->update([
                'nilai_selesai' => $lhp->nilai_selesai,
                'nilai_dalam_proses' => $lhp->nilai_dalam_proses,
                'nilai_belum_ditindaklanjuti' => $lhp->nilai_belum_ditindaklanjuti,
            ]);
        }
    }
};
