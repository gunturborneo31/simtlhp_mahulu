<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memisahkan temuan dari kepala LHP: satu LHP Inspektorat kini memiliki banyak temuan,
 * dan setiap temuan memiliki rekomendasi serta rencana aksinya sendiri.
 *
 * Data lama (satu baris LHP = satu temuan) digabung: baris dengan data kepala yang sama persis
 * (nomor, tanggal, judul laporan, tahun, pagu, bidang, jenis, OPD, ST, status) menjadi satu LHP.
 * Baris yang data kepalanya berbeda tetap menjadi LHP terpisah sehingga tidak ada data yang hilang.
 */
return new class extends Migration
{
    /**
     * SQLite membangun ulang tabel saat relasi ditambah/dihapus. Pemeriksaan foreign key harus
     * dimatikan di luar transaksi agar pembangunan ulang tidak memicu cascade delete pada data anak.
     */
    public $withinTransaction = false;

    /** @var list<string> */
    private const KOLOM_KEPALA = [
        'nomor_lhp', 'tanggal_lhp', 'judul_laporan', 'tahun_pemeriksaan', 'pagu_anggaran', 'tahun_anggaran_diawasi',
        'bidang_wilayah_kerja_id', 'jenis_pengawasan_id', 'jumlah_laporan', 'opd_id', 'nomor_st', 'tanggal_st', 'status',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::create('lhp_inspektorat_temuans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lhp_inspektorat_id')->constrained('lhp_inspektorats')->cascadeOnDelete();
                $table->string('judul_temuan');
                $table->foreignId('temuan_id')->nullable()->constrained('temuans')->nullOnDelete();
                $table->decimal('nilai_temuan', 18, 2)->default(0);
                $table->text('uraian_ringkas_penyebab')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
                $table->foreignId('lhp_inspektorat_temuan_id')->nullable()->after('lhp_inspektorat_id')
                    ->constrained('lhp_inspektorat_temuans')->cascadeOnDelete();
            });

            Schema::table('lhp_inspektorat_rencana_aksi', function (Blueprint $table) {
                $table->foreignId('lhp_inspektorat_temuan_id')->nullable()->after('lhp_inspektorat_id')
                    ->constrained('lhp_inspektorat_temuans')->cascadeOnDelete();
            });

            DB::transaction(fn () => $this->pindahkanData());

            Schema::table('lhp_inspektorats', function (Blueprint $table) {
                $table->dropForeign(['temuan_id']);
            });
            Schema::table('lhp_inspektorats', function (Blueprint $table) {
                $table->dropColumn(['judul_temuan', 'temuan_id', 'nilai_temuan', 'uraian_ringkas_penyebab']);
            });

            $this->pastikanRelasiUtuh();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::table('lhp_inspektorats', function (Blueprint $table) {
                $table->string('judul_temuan')->default('');
                $table->foreignId('temuan_id')->nullable()->constrained('temuans')->nullOnDelete();
                $table->decimal('nilai_temuan', 18, 2)->default(0);
                $table->text('uraian_ringkas_penyebab')->nullable();
            });

            DB::transaction(fn () => $this->pecahKembali());

            Schema::table('lhp_inspektorat_rencana_aksi', function (Blueprint $table) {
                $table->dropForeign(['lhp_inspektorat_temuan_id']);
            });
            Schema::table('lhp_inspektorat_rencana_aksi', function (Blueprint $table) {
                $table->dropColumn('lhp_inspektorat_temuan_id');
            });
            Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
                $table->dropForeign(['lhp_inspektorat_temuan_id']);
            });
            Schema::table('lhp_inspektorat_rekomendasis', function (Blueprint $table) {
                $table->dropColumn('lhp_inspektorat_temuan_id');
            });
            Schema::drop('lhp_inspektorat_temuans');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Setiap baris LHP lama menjadi satu temuan, lalu baris berkepala sama digabung ke baris pertama.
     */
    private function pindahkanData(): void
    {
        $kelompok = DB::table('lhp_inspektorats')->orderBy('id')->get()
            ->groupBy(fn (object $lhp): string => json_encode(array_map(fn (string $kolom) => $lhp->{$kolom}, self::KOLOM_KEPALA)));

        foreach ($kelompok as $barisSeKepala) {
            $utama = $barisSeKepala->first();

            foreach ($barisSeKepala as $lhp) {
                $temuanId = DB::table('lhp_inspektorat_temuans')->insertGetId([
                    'lhp_inspektorat_id' => $utama->id,
                    'judul_temuan' => $lhp->judul_temuan,
                    'temuan_id' => $lhp->temuan_id,
                    'nilai_temuan' => $lhp->nilai_temuan,
                    'uraian_ringkas_penyebab' => $lhp->uraian_ringkas_penyebab,
                    'created_by' => $lhp->created_by,
                    'created_at' => $lhp->created_at,
                    'updated_at' => $lhp->updated_at,
                ]);

                foreach (['lhp_inspektorat_rekomendasis', 'lhp_inspektorat_rencana_aksi'] as $tabelAnak) {
                    DB::table($tabelAnak)->where('lhp_inspektorat_id', $lhp->id)
                        ->update(['lhp_inspektorat_id' => $utama->id, 'lhp_inspektorat_temuan_id' => $temuanId]);
                }

                if ($lhp->id !== $utama->id) {
                    DB::table('lhp_submissions')->where('lhp_type', 'lhp_inspektorat')->where('lhp_id', $lhp->id)
                        ->update(['lhp_id' => $utama->id]);
                    DB::table('documents')->where('documentable_type', 'App\\Models\\LhpInspektorat')->where('documentable_id', $lhp->id)
                        ->update(['documentable_id' => $utama->id]);
                }
            }

            DB::table('lhp_inspektorats')->where('id', $utama->id)->update([
                'nilai_selesai' => $barisSeKepala->sum(fn (object $lhp): float => (float) $lhp->nilai_selesai),
                'nilai_dalam_proses' => $barisSeKepala->sum(fn (object $lhp): float => (float) $lhp->nilai_dalam_proses),
                'nilai_belum_ditindaklanjuti' => $barisSeKepala->sum(fn (object $lhp): float => (float) $lhp->nilai_belum_ditindaklanjuti),
                ...$this->rekap($utama->id),
            ]);

            DB::table('lhp_inspektorats')->whereIn('id', $barisSeKepala->pluck('id')->reject(fn (int $id): bool => $id === $utama->id))->delete();
        }
    }

    /**
     * Kebalikan dari pindahkanData(): setiap temuan kembali menjadi satu baris LHP.
     */
    private function pecahKembali(): void
    {
        foreach (DB::table('lhp_inspektorats')->orderBy('id')->get() as $lhp) {
            $temuans = DB::table('lhp_inspektorat_temuans')->where('lhp_inspektorat_id', $lhp->id)->orderBy('id')->get();

            foreach ($temuans as $urutan => $temuan) {
                $isiTemuan = [
                    'judul_temuan' => $temuan->judul_temuan,
                    'temuan_id' => $temuan->temuan_id,
                    'nilai_temuan' => $temuan->nilai_temuan,
                    'uraian_ringkas_penyebab' => $temuan->uraian_ringkas_penyebab,
                ];

                if ($urutan === 0) {
                    DB::table('lhp_inspektorats')->where('id', $lhp->id)->update($isiTemuan);
                    $lhpId = $lhp->id;
                } else {
                    $lhpId = DB::table('lhp_inspektorats')->insertGetId([
                        ...collect((array) $lhp)->except(['id', 'judul_temuan', 'temuan_id', 'nilai_temuan', 'uraian_ringkas_penyebab'])->all(),
                        ...$isiTemuan,
                        'nilai_selesai' => 0,
                        'nilai_dalam_proses' => 0,
                        'nilai_belum_ditindaklanjuti' => 0,
                    ]);
                }

                foreach (['lhp_inspektorat_rekomendasis', 'lhp_inspektorat_rencana_aksi'] as $tabelAnak) {
                    DB::table($tabelAnak)->where('lhp_inspektorat_temuan_id', $temuan->id)->update(['lhp_inspektorat_id' => $lhpId]);
                }
                DB::table('lhp_inspektorats')->where('id', $lhpId)->update($this->rekap($lhpId));
            }
        }
    }

    /**
     * @return array<string, int>
     */
    private function rekap(int $lhpId): array
    {
        $perKategori = DB::table('lhp_inspektorat_rekomendasis')
            ->join('jenis_statuses', 'jenis_statuses.id', '=', 'lhp_inspektorat_rekomendasis.jenis_status_id')
            ->where('lhp_inspektorat_rekomendasis.lhp_inspektorat_id', $lhpId)
            ->selectRaw('jenis_statuses.kode_status, COUNT(*) as total')
            ->groupBy('jenis_statuses.kode_status')
            ->pluck('total', 'kode_status');
        $jumlah = fn (string $kode): int => (int) ($perKategori[$kode] ?? 0);

        return [
            'jumlah_rekomendasi' => DB::table('lhp_inspektorat_rekomendasis')->where('lhp_inspektorat_id', $lhpId)->count(),
            'jumlah_selesai' => $jumlah('S'),
            'jumlah_dalam_proses' => $jumlah('DP'),
            'jumlah_belum_ditindaklanjuti' => $jumlah('B'),
            'jumlah_tidak_dapat_ditindaklanjuti' => $jumlah('TDDAS'),
            'jumlah_sisa' => $jumlah('DP') + $jumlah('B'),
        ];
    }

    /**
     * Gagalkan migrasi bila pembangunan ulang tabel meninggalkan relasi yang putus (SQLite).
     */
    private function pastikanRelasiUtuh(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $putus = DB::select('PRAGMA foreign_key_check');

        if ($putus !== []) {
            throw new RuntimeException('Relasi data putus setelah migrasi: '.json_encode($putus));
        }
    }
};
