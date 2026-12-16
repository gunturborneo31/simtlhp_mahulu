<?php

namespace App\Console\Commands;

use App\Models\BidangWilayahKerja;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratTemuan;
use App\Models\LhpSubmission;
use App\Models\Opd;
use App\Models\Penandatangan;
use App\Models\Rekomendasi;
use App\Models\Temuan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh dari Excel acuan Inspektorat tahun 2019, dari master sampai LHP disetujui.
 * Sumber data disimpan di storage (tidak ikut kode) karena memuat nama orang.
 */
class ContohExcel2019 extends Command
{
    public const TANDA = '[CONTOH EXCEL 2019]';

    protected $signature = 'contoh:excel-2019 {aksi : muat atau hapus} {--berkas= : Lokasi berkas JSON}';

    protected $description = 'Memuat atau menghapus data contoh dari Excel acuan tahun 2019';

    private const JENIS_PENGAWASAN = ['REG' => 'Audit Kinerja/Reguler/Rutin', 'PDTT' => 'PDTT/Terpadu', 'KASUS' => 'Kasus/Khusus'];

    private const PENANDATANGAN = [
        ['posisi' => 'kiri', 'keterangan_atas' => 'Mengetahui,', 'jabatan' => 'Sekretaris,', 'nama' => 'Ir. Anye Laing,M.Si', 'nip' => '19660404 200212 1 004'],
        ['posisi' => 'kanan', 'keterangan_atas' => null, 'jabatan' => 'Kasubag. Perencanaan Program, Evaluasi dan Pelaporan', 'nama' => 'Dominika Devung Jaang, SE', 'nip' => '19800625 200701 2 009'],
    ];

    public function handle(): int
    {
        return match ($this->argument('aksi')) {
            'muat' => $this->muat(),
            'hapus' => $this->hapus(),
            default => $this->gagal('Aksi harus "muat" atau "hapus".'),
        };
    }

    private function gagal(string $pesan): int
    {
        $this->error($pesan);

        return self::FAILURE;
    }

    private function muat(): int
    {
        $berkas = $this->option('berkas') ?: storage_path('app/private/contoh/excel-2019.json');
        if (! is_file($berkas)) {
            return $this->gagal("Berkas tidak ditemukan: {$berkas}");
        }
        if ($this->lhpContoh()->exists()) {
            return $this->gagal('Data contoh sudah ada. Jalankan aksi "hapus" lebih dulu.');
        }

        /** @var array<int, array<string, mixed>> $daftar */
        $daftar = json_decode((string) file_get_contents($berkas), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($daftar): void {
            foreach (self::PENANDATANGAN as $pejabat) {
                Penandatangan::create([...$pejabat, 'is_active' => true]);
            }
            foreach ($daftar as $isi) {
                $this->satuLhp($isi);
            }
        });

        $this->info($this->lhpContoh()->count().' LHP contoh dengan '.LhpInspektoratTemuan::whereIn('lhp_inspektorat_id', $this->lhpContoh()->select('id'))->count().' temuan berhasil dimuat (tahun 2019).');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $isi
     */
    private function satuLhp(array $isi): void
    {
        $pengelola = User::whereRelation('role', 'name', 'Pengelola Data')->value('id');
        $verifikator = User::whereRelation('role', 'name', 'Verifikator')->value('id');
        $opd = Opd::create(['kode' => sprintf('CONTOH-%02d', $isi['urut_opd']), 'nama' => $isi['obyek'], 'kecamatan' => $isi['kecamatan'], 'is_active' => false]);
        $bidang = preg_match('/INSPEKTORAT-(III|II|I|1)\//i', $isi['nomor'], $cocok)
            ? BidangWilayahKerja::firstOrCreate(['name' => 'IRBAN '.str_replace('1', 'I', strtoupper($cocok[1]))])->id
            : null;

        $lhp = LhpInspektorat::create([
            'nomor_lhp' => $isi['nomor'],
            'tanggal_lhp' => $isi['tanggal'],
            'judul_laporan' => self::TANDA.' '.$isi['obyek'],
            'tahun_pemeriksaan' => 2019,
            'pagu_anggaran' => $isi['pagu'],
            'tahun_anggaran_diawasi' => 2018,
            'bidang_wilayah_kerja_id' => $bidang,
            'jenis_pengawasan_id' => JenisPengawasan::where('name', self::JENIS_PENGAWASAN[$isi['grup']])->value('id'),
            'jumlah_laporan' => 1,
            'opd_id' => $opd->id,
            'nomor_st' => '(tidak tercantum di Excel)',
            'tanggal_st' => $isi['tanggal'],
            'status' => LhpInspektorat::STATUS_SETUJU,
            'keterangan_validasi' => self::TANDA,
            'created_by' => $pengelola,
            'validated_by' => $verifikator,
            'submitted_at' => now(),
            'validated_at' => now(),
        ]);

        foreach ($isi['temuan'] as $temuan) {
            $isianTemuan = $lhp->temuans()->create([
                'judul_temuan' => $temuan['judul'],
                'temuan_id' => $this->kodeTemuan($temuan['kode']),
                'nilai_temuan' => collect($temuan['rek'])->flatMap(fn (array $rekomendasi): array => $rekomendasi['tpgr'])->sum('nilai'),
                'uraian_ringkas_penyebab' => $temuan['uraian'],
                'created_by' => $pengelola,
            ]);

            foreach ($temuan['rek'] as $rekomendasi) {
                $this->satuRekomendasi($isianTemuan, $rekomendasi, $pengelola);
            }
        }

        $lhp->hitungUlangRekap();

        LhpSubmission::create(['lhp_type' => 'lhp_inspektorat', 'lhp_id' => $lhp->id, 'submitted_by' => $pengelola, 'validated_by' => $verifikator, 'validation_status' => LhpInspektorat::STATUS_SETUJU, 'keterangan' => self::TANDA, 'submitted_at' => now(), 'validated_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $isi
     */
    private function satuRekomendasi(LhpInspektoratTemuan $temuan, array $isi, ?int $pengelola): void
    {
        $jenis = $isi['tpgr'][0]['jenis'] ?? null;
        $rekomendasi = $temuan->rekomendasis()->create([
            'lhp_inspektorat_id' => $temuan->lhp_inspektorat_id,
            'uraian_rekomendasi' => $isi['uraian'],
            'dokumen_bahan_tl' => $isi['dok'],
            'rekomendasi_id' => Rekomendasi::where('kode_rekomendasi', $isi['kode'])->value('id'),
            'jenis_status_id' => JenisStatus::where('kode_status', $isi['st'])->value('id'),
            'jenis_kerugian_id' => $jenis ? JenisKerugian::where('name', 'Kerugian '.ucfirst($jenis))->value('id') : null,
            'created_by' => $pengelola,
        ]);

        foreach ($isi['tpgr'] as $tpgr) {
            $rekomendasi->tpgrs()->create(['nama' => $tpgr['nama'], 'nilai' => $tpgr['nilai'], 'ditarik' => $tpgr['ditarik'], 'sisa' => round($tpgr['nilai'] - $tpgr['ditarik'], 2), 'created_by' => $pengelola]);
        }
    }

    /**
     * Kode tanpa jenis (mis. 1.01.00) dibuat nonaktif agar tidak muncul di pilihan form LHP.
     */
    private function kodeTemuan(?string $kode): ?int
    {
        if ($kode === null) {
            return null;
        }

        [$kelompok, $sub, $jenis] = explode('.', $kode);
        $acuan = Temuan::where(['kode_kelompok' => $kelompok, 'kode_sub_kelompok' => $sub])->orderBy('kode_jenis')->first();

        return Temuan::firstOrCreate(
            ['kode_kelompok' => $kelompok, 'kode_sub_kelompok' => $sub, 'kode_jenis' => $jenis],
            ['deskripsi_kelompok' => $acuan?->deskripsi_kelompok ?? '-', 'deskripsi_sub_kelompok' => $acuan?->deskripsi_sub_kelompok ?? '-', 'deskripsi_jenis' => self::TANDA.' jenis tidak dirinci', 'is_active' => false],
        )->id;
    }

    private function hapus(): int
    {
        DB::transaction(function (): void {
            LhpSubmission::where('lhp_type', 'lhp_inspektorat')->whereIn('lhp_id', $this->lhpContoh()->pluck('id'))->delete();
            $this->lhpContoh()->get()->each->delete();

            Opd::where('kode', 'like', 'CONTOH-%')
                ->whereNotIn('id', LhpInspektorat::whereNotNull('opd_id')->select('opd_id'))
                ->whereNotIn('id', DB::table('lhp_bpk_ri_lhps')->whereNotNull('opd_id')->select('opd_id'))
                ->delete();
            Temuan::where('deskripsi_jenis', 'like', self::TANDA.'%')
                ->whereNotIn('id', LhpInspektoratTemuan::whereNotNull('temuan_id')->select('temuan_id'))
                ->delete();
            foreach (self::PENANDATANGAN as $pejabat) {
                Penandatangan::where(['nama' => $pejabat['nama'], 'nip' => $pejabat['nip']])->delete();
            }
        });

        $this->info('Data contoh Excel 2019 sudah dihapus.');

        return self::SUCCESS;
    }

    /**
     * @return Builder<LhpInspektorat>
     */
    private function lhpContoh(): Builder
    {
        return LhpInspektorat::query()->where('judul_laporan', 'like', self::TANDA.'%');
    }
}
