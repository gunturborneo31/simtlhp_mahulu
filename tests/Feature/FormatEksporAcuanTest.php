<?php

namespace Tests\Feature;

use App\Models\BidangWilayahKerja;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\Opd;
use App\Models\Rekomendasi;
use App\Models\Role;
use App\Models\Temuan;
use App\Models\User;
use App\Services\LaporanInspektorat;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterKodePermenpan42Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

/**
 * Menjaga ekspor tetap mengikuti Excel acuan Inspektorat.
 */
class FormatEksporAcuanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([DatabaseSeeder::class, MasterKodePermenpan42Seeder::class]);
        $this->user = User::factory()->create(['role_id' => Role::where('name', 'Verifikator')->value('id'), 'tahun_aktif' => 2026]);

        $this->buatLhp('700/001', 'Temuan satu', [['S', 'Negara', 1000, 1000], ['DP', 'Daerah', 2000, 500]]);
        $this->buatLhp('700/001', '=1+1 Temuan dua', [['B', 'Kampung', 4000, 0]]);
        $this->buatLhp('700/002', 'Temuan tiga', [['TDDAS', 'Kampung', 8000, 0]]);
    }

    /**
     * Menambah satu temuan ke LHP bernomor $nomor (LHP dibuat bila belum ada).
     *
     * @param  array<int, array{0: string, 1: string, 2: int, 3: int}>  $rekomendasi  [status, jenis kerugian, nilai, ditarik]
     */
    private function buatLhp(string $nomor, string $judul, array $rekomendasi): LhpInspektorat
    {
        $lhp = LhpInspektorat::firstOrCreate(['nomor_lhp' => $nomor], [
            'tanggal_lhp' => '2026-03-02', 'judul_laporan' => 'Pemeriksaan', 'tahun_pemeriksaan' => 2026,
            'pagu_anggaran' => 1000000, 'tahun_anggaran_diawasi' => 2025, 'bidang_wilayah_kerja_id' => BidangWilayahKerja::value('id'),
            'jenis_pengawasan_id' => JenisPengawasan::orderBy('id')->value('id'), 'jumlah_laporan' => 1, 'opd_id' => Opd::value('id'),
            'nomor_st' => 'ST', 'tanggal_st' => '2026-02-01', 'status' => LhpInspektorat::STATUS_SETUJU,
        ]);
        $temuan = $lhp->temuans()->create([
            'judul_temuan' => $judul, 'temuan_id' => Temuan::orderBy('id')->value('id'), 'nilai_temuan' => 5000, 'uraian_ringkas_penyebab' => 'Sebab',
        ]);

        foreach ($rekomendasi as [$status, $jenis, $nilai, $ditarik]) {
            $temuan->rekomendasis()->create([
                'lhp_inspektorat_id' => $lhp->id,
                'uraian_rekomendasi' => 'Rekomendasi', 'rekomendasi_id' => Rekomendasi::orderBy('kode_rekomendasi')->value('id'),
                'jenis_status_id' => JenisStatus::where('kode_status', $status)->value('id'),
                'jenis_kerugian_id' => JenisKerugian::where('name', "Kerugian {$jenis}")->value('id'),
            ])->tpgrs()->create(['nama' => "Pejabat {$status}", 'nilai' => $nilai, 'ditarik' => $ditarik, 'sisa' => $nilai - $ditarik, 'tgl_sts' => '2026-04-01']);
        }

        return $lhp;
    }

    private function unduh(string $laporan, array $filter = []): Spreadsheet
    {
        $response = $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.download', [$laporan, 'tahun' => 2026, ...$filter]))
            ->assertOk();

        return IOFactory::load($response->baseResponse->getFile()->getPathname());
    }

    /**
     * Hasil rumus yang tersimpan pada baris yang kolom A-nya berawalan label.
     */
    private function nilaiBaris(Worksheet $sheet, string $label, string $kolom): mixed
    {
        foreach (range(1, $sheet->getHighestRow()) as $baris) {
            if (str_starts_with((string) $sheet->getCell("A{$baris}")->getValue(), $label)) {
                return $sheet->getCell($kolom.$baris)->getOldCalculatedValue();
            }
        }

        $this->fail("Baris {$label} tidak ditemukan.");
    }

    private function barisTotal(Worksheet $sheet): int
    {
        return collect(range(1, $sheet->getHighestRow()))->first(fn (int $baris): bool => $sheet->getCell("A{$baris}")->getValue() === 'TOTAL');
    }

    public function test_ikhtisar_kerugian_memakai_gaya_acuan_dan_totalnya_sama_dengan_data(): void
    {
        $sheet = $this->unduh('rincian-kerugian')->getSheet(0);

        $this->assertSame('IKHTISAR KERUGIAN NEGARA/DAERAH (01)', $sheet->getCell('A2')->getValue());
        $this->assertSame('KERUGIAN KEPADA KAMPUNG', $sheet->getCell('L8')->getValue());
        $this->assertSame(['Arial Narrow', 'D99694'], [$sheet->getStyle('A11')->getFont()->getName(), $sheet->getStyle('A11')->getFill()->getStartColor()->getRGB()]);
        $this->assertEquals([1000, 2000, 12000, 15000, 1500, 13500], array_map(fn (string $kolom) => $this->nilaiBaris($sheet, 'GRAND TOTAL', $kolom), ['E', 'I', 'L', 'O', 'P', 'Q']));
    }

    public function test_data_temuan_memuat_kerugian_kampung_dan_status_sesuai_data(): void
    {
        $sheet = $this->unduh('kerugian-negara-daerah')->getSheet(0);

        $this->assertSame('D7E4BD', $sheet->getStyle('A4')->getFill()->getStartColor()->getRGB());
        $this->assertSame('KERUGIAN KAMPUNG', $sheet->getCell('G5')->getValue());
        $this->assertSame('JUMLAH TDDAS', $sheet->getCell('X4')->getValue());
        $this->assertEquals([3, 4, 1, 1, 1, 1], array_map(fn (string $kolom) => $this->nilaiBaris($sheet, 'TOTAL', $kolom), ['D', 'H', 'L', 'P', 'T', 'X']));
        $this->assertEquals([12000, 4000, 8000], array_map(fn (string $kolom) => $this->nilaiBaris($sheet, 'TOTAL', $kolom), ['K', 'W', 'AA']));
        $this->assertEquals([1000, 500, 0, 1500], array_map(fn (string $kolom) => $this->nilaiBaris($sheet, 'TOTAL', $kolom), ['M', 'N', 'R', 'V']));
    }

    public function test_drtlhp_memakai_gaya_acuan_dan_totalnya_sama_dengan_layar(): void
    {
        $sheet = $this->unduh('rekapitulasi-1', ['semester' => 1])->getSheet(0);
        $total = app(LaporanInspektorat::class)->susun('rekapitulasi-1', ['tahun' => 2026, 'semester' => 1])['data']['total'];

        $this->assertSame('SEMESTER I TAHUN 2026', $sheet->getCell('A3')->getValue());
        $this->assertSame(['Arial Narrow', 'BFBFBF'], [$sheet->getStyle('A5')->getFont()->getName(), $sheet->getStyle('A5')->getFill()->getStartColor()->getRGB()]);
        $this->assertEquals([$total['temuan_nilai'], $total['rekomendasi_nilai'], $total['status']['S']['nilai']], array_map(fn (string $kolom) => $this->nilaiBaris($sheet, 'TOTAL', $kolom), ['D', 'F', 'H']));
        $this->assertEquals(0.25, $sheet->getCell('G'.($this->barisTotal($sheet) + 1))->getOldCalculatedValue());
    }

    public function test_rekap_temuan_dan_rekap_tl_berada_dalam_satu_file(): void
    {
        $buku = $this->unduh('rekapitulasi-skpd');
        $rekap = $buku->getSheetByName('REKAP TEMUAN REKOMENDASI');
        $tl = $buku->getSheetByName('REKAP TL');

        $this->assertSame('C3D69B', $rekap->getStyle('A13')->getFill()->getStartColor()->getRGB());
        $this->assertSame('KEPATUHAN', $rekap->getCell('D8')->getValue());
        $this->assertSame('REG', $rekap->getCell('C12')->getValue());
        $this->assertEquals([3, 4], array_map(fn (string $kolom) => $this->nilaiBaris($rekap, 'Jumlah  TABEL', $kolom), ['O', 'AD']));
        $this->assertEquals([1, 1, 1, 1], array_map(fn (string $kolom) => $this->nilaiBaris($rekap, 'Jumlah  TABEL', $kolom), ['AE', 'AF', 'AG', 'AH']));
        $this->assertEquals(1000, $this->nilaiBaris($tl, 'JUMLAH', 'I'));
        $this->assertEquals([1, 2000, 1, 4000], array_map(fn (string $kolom) => $this->nilaiBaris($tl, 'JUMLAH', $kolom), ['J', 'O', 'P', 'U']));
    }

    public function test_matrik_temuan_satu_lembar_per_lhp_dengan_lambang_dan_nama_unik(): void
    {
        $buku = $this->unduh('matrik-temuan');
        $sheet = $buku->getSheet(0);

        $this->assertSame(2, $buku->getSheetCount());
        $this->assertSame(['DINAS PENDIDIKAN', 'DINAS PENDIDIKAN (2)'], $buku->getSheetNames());
        $this->assertCount(1, $sheet->getDrawingCollection());
        $this->assertSame('PEMERINTAH KABUPATEN MAHAKAM ULU', $sheet->getCell('B1')->getValue());
        $this->assertSame('1.', $sheet->getCell('C21')->getValue());
        $this->assertSame('2.', $sheet->getCell('C25')->getValue());
        $this->assertSame('=1+1 Temuan dua', $sheet->getCell('D25')->getValue());
        $this->assertFalse($sheet->getCell('D25')->isFormula(), 'Isian pengguna tidak boleh menjadi rumus.');
    }

    public function test_nomor_lhp_sama_pada_obyek_berbeda_tidak_digabung(): void
    {
        $opd = Opd::create(['kode' => 'LAIN', 'nama' => 'OBYEK LAIN']);
        LhpInspektorat::where('nomor_lhp', '700/002')->update(['nomor_lhp' => '700/001', 'opd_id' => $opd->id]);

        $this->assertSame(['DINAS PENDIDIKAN', 'OBYEK LAIN'], $this->unduh('matrik-temuan')->getSheetNames());
    }

    public function test_nama_lembar_dari_nama_opd_panjang_dan_karakter_terlarang_tetap_sah(): void
    {
        Opd::query()->update(['nama' => "BAGIAN [A]/B: KESEJAHTERAAN 'RAKYAT' SEKRETARIAT DAERAH"]);

        foreach ($this->unduh('matrik-temuan')->getSheetNames() as $nama) {
            $this->assertLessThanOrEqual(31, mb_strlen($nama));
            $this->assertDoesNotMatchRegularExpression('/[\[\]:*?\/\\\\\']/', $nama);
        }
    }

    public function test_semua_ekspor_tanpa_data_tetap_terbuka_tanpa_galat_rumus(): void
    {
        LhpInspektorat::query()->delete();

        foreach (array_keys(LaporanInspektorat::DAFTAR) as $laporan) {
            foreach ($this->unduh($laporan)->getAllSheets() as $sheet) {
                $this->assertSame([], array_values(array_filter(array_merge(...$sheet->toArray()), fn ($nilai): bool => is_string($nilai) && str_starts_with($nilai, '#'))), $laporan);
            }
        }
    }
}
