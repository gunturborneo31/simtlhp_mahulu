<?php

namespace Tests\Feature;

use App\Models\BidangWilayahKerja;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratTemuan;
use App\Models\Opd;
use App\Models\Penandatangan;
use App\Models\Rekomendasi;
use App\Models\Role;
use App\Models\Temuan;
use App\Models\User;
use App\Services\LaporanBpkRi;
use App\Services\LaporanInspektorat;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use Tests\TestCase;

class LaporanInspektoratTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private JenisPengawasan $auditKinerja;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        Temuan::create([
            'kode_kelompok' => '1',
            'deskripsi_kelompok' => 'Kepatuhan',
            'kode_sub_kelompok' => '01',
            'deskripsi_sub_kelompok' => 'Kerugian negara',
            'kode_jenis' => '01',
            'deskripsi_jenis' => 'Belanja fiktif',
        ]);

        $this->user = User::factory()->create([
            'role_id' => Role::where('name', 'Verifikator')->value('id'),
            'tahun_aktif' => 2023,
        ]);
        $this->auditKinerja = JenisPengawasan::where('name', 'Audit Kinerja/Reguler/Rutin')->firstOrFail();
    }

    /**
     * LHP Setuju (Nov 2023) dengan satu temuan berisi 2 rekomendasi (lihat tambahTemuan()).
     *
     * @param  array<string, mixed>  $atribut  Kolom LHP; kolom temuan (judul_temuan, nilai_temuan, dst.) diteruskan ke temuan pertama.
     */
    private function buatLhp(array $atribut = []): LhpInspektorat
    {
        $kolomTemuan = ['judul_temuan', 'temuan_id', 'nilai_temuan', 'uraian_ringkas_penyebab'];

        $lhp = LhpInspektorat::create([
            'nomor_lhp' => '123/AUDIT/001/TEST',
            'tanggal_lhp' => '2023-11-25',
            'judul_laporan' => 'Pemeriksaan Dinas',
            'tahun_pemeriksaan' => 2023,
            'pagu_anggaran' => 1000000,
            'tahun_anggaran_diawasi' => 2023,
            'bidang_wilayah_kerja_id' => BidangWilayahKerja::value('id'),
            'jenis_pengawasan_id' => $this->auditKinerja->id,
            'jumlah_laporan' => 1,
            'opd_id' => Opd::value('id'),
            'nomor_st' => '090/001/Inspektorat/I/2023',
            'tanggal_st' => '2023-09-17',
            'status' => LhpInspektorat::STATUS_SETUJU,
            ...array_diff_key($atribut, array_flip($kolomTemuan)),
        ]);

        $this->tambahTemuan($lhp, array_intersect_key($atribut, array_flip($kolomTemuan)));

        return $lhp->refresh();
    }

    /**
     * Temuan bernilai 2.000.000 dengan 2 rekomendasi:
     * - Kategori S, Kerugian Negara, TPGR Budi nilai 1.000.000 ditarik 400.000
     * - Kategori DP, Kerugian Daerah, TPGR Ani nilai 500.000 ditarik 0
     *
     * @param  array<string, mixed>  $atribut
     */
    private function tambahTemuan(LhpInspektorat $lhp, array $atribut = []): LhpInspektoratTemuan
    {
        $temuan = $lhp->temuans()->create([
            'judul_temuan' => 'Pengerjaan Proyek',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => 2000000,
            'uraian_ringkas_penyebab' => 'Unbalanced the amount',
            ...$atribut,
        ]);

        $selesai = $temuan->rekomendasis()->create([
            'lhp_inspektorat_id' => $lhp->id,
            'uraian_rekomendasi' => 'Kembalikan kelebihan bayar',
            'rekomendasi_id' => Rekomendasi::value('id'),
            'jenis_status_id' => JenisStatus::where('kode_status', 'S')->value('id'),
            'jenis_kerugian_id' => JenisKerugian::where('name', 'Kerugian Negara')->value('id'),
        ]);
        $selesai->tpgrs()->create(['nama' => 'Budi', 'nilai' => 1000000, 'ditarik' => 400000, 'sisa' => 600000, 'tgl_sts' => '2023-12-01']);

        $proses = $temuan->rekomendasis()->create([
            'lhp_inspektorat_id' => $lhp->id,
            'uraian_rekomendasi' => 'Perbaiki prosedur',
            'rekomendasi_id' => Rekomendasi::value('id'),
            'jenis_status_id' => JenisStatus::where('kode_status', 'DP')->value('id'),
            'jenis_kerugian_id' => JenisKerugian::where('name', 'Kerugian Daerah')->value('id'),
        ]);
        $proses->tpgrs()->create(['nama' => 'Ani', 'nilai' => 500000, 'ditarik' => 0, 'sisa' => 500000, 'tgl_sts' => '2023-12-02']);

        $lhp->hitungUlangRekap();

        return $temuan;
    }

    public function test_semua_halaman_laporan_dapat_dibuka(): void
    {
        $this->buatLhp();

        foreach (array_keys(LaporanInspektorat::DAFTAR) as $laporan) {
            $this->actingAs($this->user)
                ->get(route('laporan-inspektorat.show', $laporan))
                ->assertOk()
                ->assertSee('Download');
        }

        $this->actingAs($this->user)->get('/laporan/inspektorat/tidak-ada')->assertNotFound();
    }

    public function test_filter_tahun_dapat_menampilkan_semua_tahun(): void
    {
        $this->buatLhp(['judul_temuan' => 'Temuan Tahun 2023']);
        $this->buatLhp(['nomor_lhp' => '456/AUDIT/2024', 'tahun_pemeriksaan' => 2024, 'tanggal_lhp' => '2024-03-10', 'judul_temuan' => 'Temuan Tahun 2024']);

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', 'matrik-temuan'))
            ->assertOk()
            ->assertSee('Temuan Tahun 2023')
            ->assertDontSee('Temuan Tahun 2024');

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'tahun' => 'semua']))
            ->assertOk()
            ->assertSee('<option value="semua" selected>Semua Tahun</option>', false)
            ->assertSee('Temuan Tahun 2023')
            ->assertSee('Temuan Tahun 2024')
            ->assertSee('TAHUN PEMERIKSAAN : SEMUA')
            ->assertSee('form="filter-laporan" formaction="'.route('laporan-inspektorat.download', 'matrik-temuan').'"', false)
            ->assertSee('<option value="semua" selected>', false);

        foreach (array_keys(LaporanInspektorat::DAFTAR) as $laporan) {
            $this->actingAs($this->user)->get(route('laporan-inspektorat.show', [$laporan, 'tahun' => 'semua']))->assertOk();
            $this->actingAs($this->user)->get(route('laporan-inspektorat.download', [$laporan, 'tahun' => 'semua']))->assertOk();
        }
        foreach (array_keys(LaporanBpkRi::DAFTAR) as $laporan) {
            $this->actingAs($this->user)->get(route('laporan-bpk-ri.show', [$laporan, 'tahun' => 'semua']))->assertOk();
            $this->actingAs($this->user)->get(route('laporan-bpk-ri.download', [$laporan, 'tahun' => 'semua']))->assertOk();
        }

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'tahun' => 'abc']))
            ->assertSessionHasErrors('tahun');
    }

    public function test_rincian_kerugian_hanya_memuat_lhp_setuju_dan_memisah_negara_daerah(): void
    {
        $this->buatLhp();
        $this->buatLhp(['nomor_lhp' => 'LHP-MASIH-DRAFT', 'status' => LhpInspektorat::STATUS_DRAFT]);

        $hasil = app(LaporanInspektorat::class)->susun('rincian-kerugian', ['tahun' => 2023]);
        $grupAudit = $hasil['data']['grup']->firstWhere('jenis.id', $this->auditKinerja->id);

        $this->assertCount(1, $grupAudit['lhps']);
        $this->assertSame(['nilai' => 1000000.0, 'ditarik' => 400000.0, 'sisa' => 600000.0], $grupAudit['jumlah']['negara']);
        $this->assertSame(['nilai' => 500000.0, 'ditarik' => 0.0, 'sisa' => 500000.0], $grupAudit['jumlah']['daerah']);

        $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.show', ['rincian-kerugian', 'tahun' => 2023]))
            ->assertSee('RINCIAN KERUGIAN')
            ->assertSee('Budi')
            ->assertSee('1.000.000')
            ->assertDontSee('LHP-MASIH-DRAFT');
    }

    public function test_rincian_kerugian_menampilkan_penanggung_jawab_sebagai_nama_tpgr(): void
    {
        $lhp = $this->buatLhp();
        $temuanBerPenanggungJawab = $this->tambahTemuan($lhp, ['judul_temuan' => 'Temuan Ber-Penanggung Jawab']);
        $temuanBerPenanggungJawab->penanggungJawabs()->createMany([
            ['nama' => 'Kepala Dinas X', 'nilai_temuan' => 1500000, 'nilai_selesai' => 500000, 'nilai_belum' => 1000000],
            ['nama' => 'Bendahara Y', 'nilai_temuan' => 500000, 'nilai_selesai' => 0, 'nilai_belum' => 500000],
        ]);

        $hasil = app(LaporanInspektorat::class)->susun('rincian-kerugian', ['tahun' => 2023]);
        $grupAudit = $hasil['data']['grup']->firstWhere('jenis.id', $this->auditKinerja->id);
        $baris = $grupAudit['lhps']->firstWhere('temuan.id', $temuanBerPenanggungJawab->id)['tpgr'];

        $this->assertSame(['Kepala Dinas X', 'Bendahara Y'], $baris->pluck('tpgr.nama')->all());
        $this->assertSame(['negara', 'negara'], $baris->pluck('jenis')->all());
        // Temuan pertama (tanpa penanggung jawab) tetap dari TPGR: negara 1.000.000/400.000/600.000.
        $this->assertSame(['nilai' => 3000000.0, 'ditarik' => 900000.0, 'sisa' => 2100000.0], $grupAudit['jumlah']['negara']);

        $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.show', ['rincian-kerugian', 'tahun' => 2023]))
            ->assertOk()
            ->assertSeeInOrder(['Temuan Ber-Penanggung Jawab', 'Kepala Dinas X', '1.500.000', '500.000', '1.000.000', 'Bendahara Y', '500.000']);

        $file = $this->actingAs($this->user)->get(route('laporan-inspektorat.download', ['rincian-kerugian', 'tahun' => 2023]))->baseResponse->getFile()->getPathname();
        $kolomD = collect(IOFactory::load($file)->getSheet(0)->rangeToArray('D11:D40'))->flatten()->filter()->values()->all();
        $this->assertContains('Kepala Dinas X', $kolomD);
        $this->assertContains('Bendahara Y', $kolomD);
    }

    public function test_rekapitulasi_1_menghitung_status_dan_menyaring_semester(): void
    {
        $this->buatLhp();
        $laporan = app(LaporanInspektorat::class);

        $semester2 = $laporan->susun('rekapitulasi-1', ['tahun' => 2023, 'semester' => 2])['data'];
        $this->assertSame(1, $semester2['total']['temuan_jumlah']);
        $this->assertSame(2000000.0, $semester2['total']['temuan_nilai']);
        $this->assertSame(2, $semester2['total']['rekomendasi_jumlah']);
        $this->assertSame(1500000.0, $semester2['total']['rekomendasi_nilai']);
        $this->assertSame(['jumlah' => 1, 'nilai' => 400000.0], $semester2['total']['status']['S']);
        $this->assertSame(['jumlah' => 1, 'nilai' => 0.0], $semester2['total']['status']['DP']);
        $this->assertSame(['jumlah' => 0, 'nilai' => 1100000.0], $semester2['total']['status']['B']);
        $this->assertSame('TAHUN 2023', $laporan->susun('rekapitulasi-1', ['tahun' => 2023, 'semester' => 0])['judul'][2]);
        $this->assertSame(1, $laporan->susun('rekapitulasi-1', ['tahun' => 2023, 'semester' => 0])['data']['total']['temuan_jumlah']);
        $this->assertSame(50.0, $semester2['persentase']['S']);
        $this->assertCount(8, $semester2['baris']);

        $semester1 = $laporan->susun('rekapitulasi-1', ['tahun' => 2023, 'semester' => 1])['data'];
        $this->assertSame(0, $semester1['total']['temuan_jumlah']);
        $this->assertSame(0.0, $semester1['persentase']['S']);
    }

    public function test_rekapitulasi_2_mengelompokkan_per_tahun(): void
    {
        $this->buatLhp();
        $this->buatLhp(['tahun_pemeriksaan' => 2022, 'tanggal_lhp' => '2022-03-01']);

        $grup = app(LaporanInspektorat::class)->susun('rekapitulasi-2', [])['data']['grup'];

        $this->assertCount(1, $grup);
        $this->assertSame([2023, 2022], $grup[0]['tahun']->keys()->all());
    }

    public function test_kerugian_negara_daerah_menampilkan_persentase_jumlah_rekomendasi_per_status(): void
    {
        $this->buatLhp();

        $data = app(LaporanInspektorat::class)->susun('kerugian-negara-daerah', ['tahun' => 2023])['data'];
        $this->assertSame(['S' => 50.0, 'DP' => 50.0, 'B' => 0.0, 'TDDAS' => 0.0], $data['persentase']);

        $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.show', ['kerugian-negara-daerah', 'tahun' => 2023]))
            ->assertOk()
            ->assertSee('PERSENTASE PENYELESAIAN')
            ->assertSee('50,00%')
            ->assertSee('0,00%');
    }

    public function test_kerugian_negara_daerah_persentase_nol_saat_tidak_ada_rekomendasi(): void
    {
        $data = app(LaporanInspektorat::class)->susun('kerugian-negara-daerah', ['tahun' => 2023])['data'];

        $this->assertSame(['S' => 0.0, 'DP' => 0.0, 'B' => 0.0, 'TDDAS' => 0.0], $data['persentase']);
    }

    public function test_kerugian_negara_daerah_memisah_nilai_per_jenis_kerugian(): void
    {
        $this->buatLhp();

        $total = app(LaporanInspektorat::class)->susun('kerugian-negara-daerah', ['tahun' => 2023])['data']['total'];

        $this->assertSame(1, $total['obyek']);
        $this->assertSame(['negara' => 1000000.0, 'daerah' => 500000.0, 'kampung' => 0.0], $total['rekomendasi_nilai']);
        $this->assertSame(['negara' => 400000.0, 'daerah' => 0.0, 'kampung' => 0.0], $total['selesai_nilai']);
        $this->assertSame(1, $total['sisa_jumlah']);
        $this->assertSame(['negara' => 600000.0, 'daerah' => 500000.0, 'kampung' => 0.0], $total['sisa_nilai']);
    }

    public function test_rekapitulasi_skpd_menghitung_per_kode_temuan_dan_rekomendasi(): void
    {
        $this->buatLhp();

        $hasil = app(LaporanInspektorat::class)->susun('rekapitulasi-skpd', ['tahun' => 2023])['data'];
        $baris = $hasil['grup']->firstWhere('jenis.id', $this->auditKinerja->id)['baris'][0];

        $this->assertSame(1, $baris['lhp']);
        $this->assertSame(1, $baris['temuan']['1.01']);
        $this->assertSame(2, $baris['rekomendasi'][Rekomendasi::value('id')]);
        $this->assertSame(2, $baris['jumlah_rekomendasi']);
        $this->assertSame(['S' => 1, 'DP' => 1, 'B' => 0, 'TDDAS' => 0], $baris['tindak_lanjut']);
        $this->assertSame(2, $hasil['total']['jumlah_rekomendasi']);
        $this->assertSame(1, $hasil['total']['tindak_lanjut']['S']);
    }

    public function test_download_rekapitulasi_skpd_memuat_kolom_tindak_lanjut_dan_jumlah_seluruh(): void
    {
        $this->buatLhp();

        $response = $this->actingAs($this->user)->get(route('laporan-inspektorat.download', ['rekapitulasi-skpd', 'tahun' => 2023]));
        $isi = collect(IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, false, false))->flatten();

        $this->assertTrue($isi->contains('TINDAK LANJUT'));
        $this->assertFalse($isi->contains('TDDAS'), 'Kolom TDDAS hanya muncul bila ada datanya.');
        $this->assertTrue($isi->contains('Jumlah  TABEL A'));
    }

    public function test_semua_laporan_tidak_memiliki_filter_nomor_lhp_dan_nomor_st(): void
    {
        $this->buatLhp();
        $this->buatLhp(['nomor_lhp' => 'LHP-LAIN']);

        foreach (array_keys(LaporanInspektorat::DAFTAR) as $laporan) {
            $this->actingAs($this->user)->get(route('laporan-inspektorat.show', $laporan))
                ->assertOk()
                ->assertDontSee('name="nomor_lhp"', false)
                ->assertDontSee('name="nomor_st"', false);
        }

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'nomor_lhp' => 'LHP-LAIN']))
            ->assertOk()
            ->assertSee('123/AUDIT/001/TEST')
            ->assertSee('LHP-LAIN')
            ->assertDontSee('NOMOR ST :')
            ->assertDontSee('NOMOR LHP :');
    }

    public function test_matrik_temuan_mengelompokkan_temuan_per_lhp_dan_menghitung_nilai_belum_selesai(): void
    {
        $lhp = $this->buatLhp();
        $lhp->temuans->first()->rencanaAksi()->create(['lhp_inspektorat_id' => $lhp->id, 'keterangan' => 'Menyetor kelebihan bayar ke kas daerah']);
        $this->tambahTemuan($lhp, ['judul_temuan' => 'Pajak belum disetor']);
        $this->buatLhp(['nomor_lhp' => 'LHP-LAIN']);

        $data = app(LaporanInspektorat::class)->susun('matrik-temuan', ['tahun' => 2023])['data'];
        $grup = $data['grup']->firstWhere('lhp.nomor_lhp', '123/AUDIT/001/TEST');

        $this->assertCount(2, $data['grup']);
        $this->assertCount(2, $grup['temuan']);
        $this->assertSame(4, $grup['jumlah_baris']);
        $this->assertSame(['Menyetor kelebihan bayar ke kas daerah'], $grup['temuan'][0]['tindak_lanjut']->pluck('teks')->all());

        $rekomendasiSelesai = $grup['temuan'][0]['rekomendasi'][0];
        $this->assertSame(1000000.0, $rekomendasiSelesai['nilai']);
        $this->assertSame(400000.0, $rekomendasiSelesai['sesuai']);
        $this->assertSame(600000.0, $rekomendasiSelesai['belum']);
        $this->assertSame(6000000.0, $data['total']['temuan']);
        $this->assertSame(3300000.0, $data['total']['belum']);
    }

    public function test_matrik_temuan_memakai_nilai_penanggung_jawab_dan_administrasi_bernilai_nol(): void
    {
        $lhp = $this->buatLhp();
        [$uang, $administrasi] = $lhp->temuans->first()->rekomendasis()->orderBy('id')->get()->all();
        $administrasi->update(['jenis_rekomendasi' => 'administrasi']);
        foreach ([[$uang, 'Budi', 700000, 250000], [$uang, 'Sari', 300000, 100000], [$administrasi, 'Kepala Dinas', 1, 0]] as [$rekomendasi, $nama, $nilai, $selesai]) {
            $rekomendasi->penanggungJawabs()->create([
                'lhp_inspektorat_temuan_id' => $rekomendasi->lhp_inspektorat_temuan_id,
                'nama' => $nama, 'nilai_temuan' => $nilai, 'nilai_selesai' => $selesai, 'nilai_belum' => $nilai - $selesai,
            ]);
        }

        $data = app(LaporanInspektorat::class)->susun('matrik-temuan', ['tahun' => 2023])['data'];
        [$barisUang, $barisAdministrasi] = $data['grup'][0]['temuan'][0]['rekomendasi']->all();

        $this->assertSame([1000000.0, 350000.0, 650000.0], [$barisUang['nilai'], $barisUang['sesuai'], $barisUang['belum']]);
        $this->assertSame([0.0, 0.0, 0.0], [$barisAdministrasi['nilai'], $barisAdministrasi['sesuai'], $barisAdministrasi['belum']]);
        $this->assertSame([1000000.0, 350000.0, 650000.0], [$data['total']['nilai'], $data['total']['sesuai'], $data['total']['belum']]);

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'tahun' => 2023]))
            ->assertOk()
            ->assertSeeInOrder(['1.000.000', '350.000', '650.000']);
    }

    public function test_drtlhp_memakai_nilai_penanggung_jawab(): void
    {
        $lhp = $this->buatLhp();
        [$uang, $administrasi] = $lhp->temuans->first()->rekomendasis()->orderBy('id')->get()->all();
        $administrasi->update(['jenis_rekomendasi' => 'administrasi']);
        foreach ([[$uang, 'Budi', 1000000, 400000], [$administrasi, 'Kepala Dinas', 1, 0]] as [$rekomendasi, $nama, $nilai, $selesai]) {
            $rekomendasi->penanggungJawabs()->create([
                'lhp_inspektorat_temuan_id' => $rekomendasi->lhp_inspektorat_temuan_id,
                'nama' => $nama, 'nilai_temuan' => $nilai, 'nilai_selesai' => $selesai, 'nilai_belum' => $nilai - $selesai,
            ]);
        }
        $uang->update(['jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id')]);
        $administrasi->update(['jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id')]);

        $total = app(LaporanInspektorat::class)->susun('rekapitulasi-1', ['tahun' => 2023])['data']['total'];

        $this->assertSame(1000000.0, $total['rekomendasi_nilai']);
        $this->assertSame(400000.0, $total['status']['S']['nilai']);
        $this->assertSame(600000.0, $total['status']['B']['nilai']);

        $totalRekap2 = app(LaporanInspektorat::class)->susun('rekapitulasi-2', [])['data']['total'];
        $this->assertSame([1000000.0, 400000.0, 600000.0], [$totalRekap2['rekomendasi_nilai'], $totalRekap2['status']['S']['nilai'], $totalRekap2['status']['B']['nilai']]);

        $kerugian = app(LaporanInspektorat::class)->susun('kerugian-negara-daerah', ['tahun' => 2023])['data']['total'];
        $this->assertSame([1000000.0, 0.0], [$kerugian['rekomendasi_nilai']['negara'], $kerugian['rekomendasi_nilai']['daerah']]);
        $this->assertSame(400000.0, $kerugian['selesai_nilai']['negara']);
        $this->assertSame(600000.0, $kerugian['sisa_nilai']['negara']);
    }

    public function test_matrik_temuan_menampilkan_tindak_lanjut_dari_setoran_dan_upload_dokumen(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans->first();
        [$uang] = $temuan->rekomendasis()->orderBy('id')->get()->all();
        $temuan->rencanaAksi()->create(['lhp_inspektorat_id' => $lhp->id, 'keterangan' => 'Menyusun jadwal pengembalian']);
        $budi = $uang->penanggungJawabs()->create([
            'lhp_inspektorat_temuan_id' => $temuan->id, 'nama' => 'Budi', 'nilai_temuan' => 700000, 'nilai_selesai' => 250000, 'nilai_belum' => 450000,
        ]);
        $budi->setorans()->create(['nilai_selesai' => 250000]);
        $susulan = $budi->setorans()->create(['nilai_selesai' => 100000, 'status_validasi' => 'menunggu_validasi']);
        $berkas = ['disk' => 'local', 'mime_type' => 'application/pdf', 'file_size' => 10, 'created_by' => $this->user->id];
        $budi->documents()->create([...$berkas, 'document_type' => 'penanggung_jawab', 'file_name' => 'stS.pdf', 'file_path' => 'a/sts.pdf', 'keterangan' => 'Bukti STS']);
        $budi->documents()->create([...$berkas, 'document_type' => 'penanggung_jawab', 'file_name' => 'susulan.pdf', 'file_path' => 'a/s.pdf', 'lhp_inspektorat_penanggung_jawab_setoran_id' => $susulan->id]);
        $uang->documents()->create([...$berkas, 'document_type' => 'rekomendasi', 'file_name' => 'surat-pernyataan.pdf', 'file_path' => 'a/sp.pdf']);
        $tlhp = $uang->documents()->create([...$berkas, 'document_type' => 'tlhp', 'file_name' => 'STS dan Rekon.pdf', 'file_path' => 'a/tlhp.pdf', 'keterangan' => 'Bukti STS']);
        $temuan->documents()->create([...$berkas, 'document_type' => 'tlhp', 'file_name' => 'tlhp-temuan.pdf', 'file_path' => 'a/t.pdf']);

        $tindakLanjut = app(LaporanInspektorat::class)->susun('matrik-temuan', ['tahun' => 2023])['data']['grup'][0]['temuan'][0]['tindak_lanjut'];

        $this->assertSame([
            'Menyusun jadwal pengembalian',
            'TLHP: tlhp-temuan.pdf',
            'Rekomendasi 1 — TLHP: STS dan Rekon.pdf (Bukti STS)',
            'Rekomendasi 1 — Dokumen: surat-pernyataan.pdf',
            'Rekomendasi 1 — Budi: setor Rp 250.000',
            'Rekomendasi 1 — Budi — Dokumen: stS.pdf (Bukti STS)',
        ], $tindakLanjut->pluck('teks')->all());

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'tahun' => 2023]))
            ->assertOk()
            ->assertSee('Budi: setor Rp 250.000')
            ->assertSee(route('lhp-inspektorat.tlhp.unduh', $tlhp->id))
            ->assertSee(route('lhp-inspektorat.tlhp.pratinjau', $tlhp->id))
            ->assertSee('Pratinjau')
            ->assertSee('STS dan Rekon.pdf (Bukti STS)')
            ->assertDontSee('susulan.pdf');
    }

    public function test_download_matrik_temuan_mengikuti_format_cetak_inspektorat(): void
    {
        $lhp = $this->buatLhp();
        $lhp->opd->update(['kecamatan' => 'Long Apari']);
        $lhp->rekomendasis->first()->update(['dokumen_bahan_tl' => 'Bukti setor ke kas daerah']);

        $response = $this->actingAs($this->user)->get(route('laporan-inspektorat.download', ['matrik-temuan', 'tahun' => 2023]));
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $isi = collect($sheet->toArray(null, false, false))->flatten();

        $this->assertTrue($isi->contains('DAFTAR TEMUAN DAN TINDAK LANJUT HASIL PEMERIKSAAN'));
        $this->assertTrue($isi->contains('12=8-11'));
        $this->assertTrue($isi->contains('Bukti setor ke kas daerah'));
        $this->assertTrue($isi->contains('LONG APARI'));
        $this->assertTrue($isi->contains('=K22-O22'), 'Nilai belum selesai memakai rumus seperti acuan.');
        $this->assertEquals(600000, $sheet->getCell('P22')->getOldCalculatedValue(), 'Hasil rumus harus ikut tersimpan.');
        $this->assertSame('landscape', $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_LEGAL, $sheet->getPageSetup()->getPaperSize());
        $this->assertEqualsWithDelta(36.5, $sheet->getColumnDimension('D')->getWidth(), 0.01);
    }

    public function test_download_menghasilkan_file_excel_berisi_data_laporan(): void
    {
        $this->buatLhp();

        foreach (array_keys(LaporanInspektorat::DAFTAR) as $laporan) {
            $response = $this->actingAs($this->user)
                ->get(route('laporan-inspektorat.download', [$laporan, 'tahun' => 2023]))
                ->assertOk()
                ->assertDownload();

            $this->assertNotEmpty(IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(), $laporan);
        }

        $response = $this->actingAs($this->user)->get(route('laporan-inspektorat.download', ['rincian-kerugian', 'tahun' => 2023]));
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $isi = collect($sheet->toArray(null, false, false))->flatten();

        $this->assertTrue($isi->contains('IKHTISAR KERUGIAN NEGARA/DAERAH (01)'));
        $this->assertTrue($isi->contains('Budi'));
        $this->assertTrue($isi->contains(fn ($nilai) => is_numeric($nilai) && (float) $nilai === 1000000.0), 'Nilai harus tersimpan sebagai angka, bukan teks.');
    }

    public function test_blok_tanda_tangan_tampil_di_halaman_dan_excel_dari_penandatangan_aktif(): void
    {
        $this->buatLhp();
        Penandatangan::factory()->kiri()->create(['jabatan' => 'Sekretaris', 'nama' => 'Pejabat Kiri', 'nip' => '111']);
        Penandatangan::factory()->create(['jabatan' => 'Kasubag Pelaporan', 'nama' => 'Pejabat Kanan Lama']);
        Penandatangan::factory()->create(['jabatan' => 'Kasubag Pelaporan', 'nama' => 'Pejabat Kanan']);
        Penandatangan::factory()->create(['nama' => 'Pejabat Nonaktif', 'is_active' => false]);

        $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.show', ['rekapitulasi-1', 'tahun' => 2023]))
            ->assertOk()
            ->assertSee('Mengetahui,')
            ->assertSee('Pejabat Kiri')
            ->assertSee('NIP 111')
            ->assertSee('Pejabat Kanan')
            ->assertDontSee('Pejabat Kanan Lama')
            ->assertDontSee('Pejabat Nonaktif');

        $response = $this->actingAs($this->user)->get(route('laporan-inspektorat.download', ['matrik-temuan', 'tahun' => 2023]));
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $isi = collect($sheet->toArray(null, false, false))->flatten();

        $this->assertTrue($isi->contains('Pejabat Kiri'));
        $this->assertTrue($isi->contains('Pejabat Kanan'));
        $this->assertTrue($isi->contains(fn ($nilai) => is_string($nilai) && str_starts_with($nilai, 'Ujoh Bilang, ')));
        $this->assertFalse($isi->contains('Pejabat Nonaktif'));
        $this->assertEqualsWithDelta(36.5, $sheet->getColumnDimension('D')->getWidth(), 0.01);
    }

    public function test_blok_tanda_tangan_tidak_tampil_tanpa_penandatangan_aktif(): void
    {
        $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.show', ['rekapitulasi-1', 'tahun' => 2023]))
            ->assertOk()
            ->assertDontSee('Ujoh Bilang,');
    }

    public function test_matrik_dan_rincian_kerugian_dapat_dicetak_per_status(): void
    {
        $lhp = $this->buatLhp();
        // Penanggung jawab rekomendasi Dalam Proses pada temuan kedua hanya ikut pilihan Dalam Proses.
        $temuan = $this->tambahTemuan($lhp, ['judul_temuan' => 'Temuan kedua']);
        [$selesai, $proses] = $temuan->rekomendasis()->orderBy('id')->get()->all();
        $temuan->penanggungJawabs()->create(['lhp_inspektorat_rekomendasi_id' => $selesai->id, 'nama' => 'PJ Selesai', 'nilai_temuan' => 700, 'nilai_selesai' => 700, 'nilai_belum' => 0]);
        $temuan->penanggungJawabs()->create(['lhp_inspektorat_rekomendasi_id' => $proses->id, 'nama' => 'PJ Proses', 'nilai_temuan' => 900, 'nilai_selesai' => 0, 'nilai_belum' => 900]);

        $harapan = [
            'matrik-temuan' => ['' => ['Kembalikan kelebihan bayar', 'Perbaiki prosedur'], 'S' => ['Kembalikan kelebihan bayar'], 'DP' => ['Perbaiki prosedur'], 'B' => [], 'TDDAS' => []],
            'rincian-kerugian' => ['' => ['Budi', 'Ani', 'PJ Selesai', 'PJ Proses'], 'S' => ['Budi', 'PJ Selesai'], 'DP' => ['Ani', 'PJ Proses'], 'B' => [], 'TDDAS' => []],
        ];

        foreach ($harapan as $laporan => $perStatus) {
            foreach ($perStatus as $status => $tampil) {
                $parameter = [$laporan, 'tahun' => 2023, 'status_tl' => $status];
                $halaman = $this->actingAs($this->user)->get(route('laporan-inspektorat.show', $parameter))->assertOk();
                $berkas = $this->actingAs($this->user)->get(route('laporan-inspektorat.download', $parameter))->assertOk();
                $excel = collect(IOFactory::load($berkas->baseResponse->getFile()->getPathname())->getSheet(0)->toArray(null, false, false))->flatten()->filter()->implode('|');
                foreach ($perStatus[''] as $teks) {
                    $ada = in_array($teks, $tampil, true);
                    $ada ? $halaman->assertSee($teks) : $halaman->assertDontSee($teks);
                    $this->assertSame($ada, str_contains($excel, $teks), "{$laporan} {$status}: {$teks}");
                }
                $this->assertSame($status !== '', str_contains($excel, 'STATUS TINDAK LANJUT|'), "{$laporan} {$status}");
            }
        }

        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'tahun' => 2023, 'status_tl' => 'DP']))
            ->assertSee('STATUS TINDAK LANJUT : DALAM PROSES');
        $this->actingAs($this->user)->get(route('laporan-inspektorat.show', ['matrik-temuan', 'status_tl' => 'belum_sesuai']))->assertSessionHasErrors('status_tl');
    }

    public function test_tombol_download_13_di_daftar_lhp_mengarah_ke_rincian_kerugian(): void
    {
        $this->actingAs($this->user)
            ->get(route('lhp-inspektorat.index'))
            ->assertSee('action="'.route('laporan-inspektorat.download', 'rincian-kerugian').'"', false)
            ->assertSee('name="tahun" value="2023"', false)
            ->assertSee('Sulit Ditindaklanjuti');
    }

    public function test_rekapitulasi_skpd_menghitung_satu_lhp_untuk_beberapa_temuan(): void
    {
        $lhp = $this->buatLhp();
        $this->tambahTemuan($lhp, ['judul_temuan' => 'Temuan kedua']);
        $this->buatLhp(['nomor_lhp' => 'LHP-LAIN']);

        $total = app(LaporanInspektorat::class)->susun('rekapitulasi-skpd', ['tahun' => 2023])['data']['total'];

        $this->assertSame(2, $total['lhp']);
        $this->assertSame(3, $total['jumlah_temuan']);
        $this->assertSame(6, $total['jumlah_rekomendasi']);
    }

    public function test_tanggal_tanda_tangan_memakai_waktu_makassar(): void
    {
        $this->travelTo('2026-11-30 22:00:00');
        Penandatangan::factory()->create();

        $this->actingAs($this->user)
            ->get(route('laporan-inspektorat.show', ['rekapitulasi-1', 'tahun' => 2023]))
            ->assertSee('Ujoh Bilang, 01 Desember 2026');
    }
}
