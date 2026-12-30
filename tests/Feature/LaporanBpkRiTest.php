<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\LhpBpkRi;
use App\Models\LhpBpkRiSubObjekTemuan;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Models\Opd;
use App\Models\Role;
use App\Models\User;
use App\Services\LaporanBpkRi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanBpkRiTest extends TestCase
{
    use RefreshDatabase;

    private User $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->pengelola = User::factory()->create([
            'role_id' => Role::where('name', 'Pengelola Data')->value('id'),
            'tahun_aktif' => 2023,
        ]);
    }

    /**
     * ST "LKPD TA 2023" → LHP (Nov 2023) → sub objek "Pendapatan" → temuan nilai 1.500.000 dengan
     * 2 rekomendasi: Sesuai 200.000 dan Belum Ditindaklanjuti 500.000.
     */
    private function buatTemuan(string $objek = 'LKPD TA 2023', int $tahun = 2023, string $tanggalLhp = '2023-11-24'): LhpBpkRiSubObjekTemuan
    {
        $st = LhpBpkRi::create([
            'nomor_st' => "ST/{$objek}",
            'tanggal_st' => "{$tahun}-01-10",
            'tanggal_mulai_st' => "{$tahun}-01-10",
            'tanggal_berakhir_st' => "{$tahun}-02-10",
            'perihal_surat_tugas' => 'Pemeriksaan LKPD',
            'objek_pemeriksaan' => $objek,
        ]);
        $lhp = $st->lhps()->create([
            'nomor_lhp' => "LHP/{$objek}",
            'tanggal_lhp' => $tanggalLhp,
            'opd_id' => Opd::value('id'),
            'judul_laporan' => 'Laporan Keuangan',
            'tahun_pemeriksaan' => $tahun,
        ]);
        $sub = $lhp->subObjeks()->create(['nama_sub_objek' => 'Pendapatan']);
        $lhp->subObjeks()->create(['nama_sub_objek' => 'Sistem pengendalian intern']);

        $temuan = $sub->temuans()->create([
            'judul_temuan' => 'Pencatatan PAD belum memadai',
            'nilai_temuan' => 1500000,
            'paket_pekerjaan' => 'Pajak Daerah',
        ]);
        $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'uraian 1', 'nilai_rekomendasi' => 200000, 'status' => 'sesuai',
            'tindak_lanjut' => 'Sudah disetor', 'rencana_aksi' => 'Setor ke kas daerah', 'waktu_pelaksanaan' => 'Desember 2023',
        ]);
        $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'uraian 2', 'nilai_rekomendasi' => 500000, 'status' => 'belum_ditindaklanjuti',
        ]);

        return $temuan;
    }

    public function test_pengelola_dapat_mengelola_rekomendasi_temuan_bpk(): void
    {
        $temuan = $this->buatTemuan();

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.rekomendasi.index', $temuan->id))
            ->assertOk()
            ->assertSee('Pencatatan PAD belum memadai')
            ->assertSee('Sesuai dengan Rekomendasi');

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.rekomendasi.store', $temuan->id), [
                'uraian_rekomendasi' => 'uraian 3',
                'nilai_rekomendasi' => '1.250.000',
                'status' => 'tddas',
                'rencana_aksi' => 'Koordinasi',
            ])
            ->assertRedirect(route('lhp-bpk-ri.rekomendasi.index', $temuan->id))
            ->assertSessionHas('success', 'Data Rekomendasi BPK berhasil ditambahkan!');

        $baru = $temuan->rekomendasis()->where('uraian_rekomendasi', 'uraian 3')->firstOrFail();
        $this->assertSame('1250000.00', $baru->nilai_rekomendasi);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.rekomendasi.update', [$temuan->id, $baru->id]), [
                'uraian_rekomendasi' => 'uraian 3 revisi', 'nilai_rekomendasi' => '0', 'status' => 'sesuai',
            ])
            ->assertRedirect();
        $this->assertSame('sesuai', $baru->refresh()->status);

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-bpk-ri.rekomendasi.destroy', [$temuan->id, $baru->id]))
            ->assertRedirect();
        $this->assertDatabaseMissing('lhp_bpk_ri_temuan_rekomendasis', ['id' => $baru->id]);
    }

    public function test_status_rekomendasi_harus_valid_dan_verifikator_hanya_melihat(): void
    {
        $temuan = $this->buatTemuan();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.rekomendasi.store', $temuan->id), ['uraian_rekomendasi' => 'x', 'nilai_rekomendasi' => 0, 'status' => 'ngawur'])
            ->assertSessionHasErrors('status');

        $verifikator = User::factory()->create(['role_id' => Role::where('name', 'Verifikator')->value('id')]);
        $this->actingAs($verifikator)->get(route('lhp-bpk-ri.rekomendasi.index', $temuan->id))->assertOk()->assertDontSee('Simpan Perubahan');
        $this->actingAs($verifikator)
            ->post(route('lhp-bpk-ri.rekomendasi.store', $temuan->id), ['uraian_rekomendasi' => 'x', 'nilai_rekomendasi' => 0, 'status' => 'sesuai'])
            ->assertForbidden();
    }

    public function test_rekomendasi_milik_temuan_lain_tidak_bisa_dihapus(): void
    {
        $temuanA = $this->buatTemuan('LKPD A');
        $temuanB = $this->buatTemuan('LKPD B');

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-bpk-ri.rekomendasi.destroy', [$temuanA->id, $temuanB->rekomendasis()->value('id')]))
            ->assertNotFound();
    }

    public function test_halaman_sub_objek_menampilkan_tombol_rekomendasi(): void
    {
        $temuan = $this->buatTemuan();

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.sub-objek', $temuan->subObjek->lhp_bpk_ri_lhp_id))
            ->assertSee(route('lhp-bpk-ri.rekomendasi.index', $temuan->id))
            ->assertSee('Rekomendasi (2)');
    }

    public function test_semua_halaman_laporan_bpk_dapat_dibuka(): void
    {
        $this->buatTemuan();

        foreach (array_keys(LaporanBpkRi::DAFTAR) as $laporan) {
            $this->actingAs($this->pengelola)
                ->get(route('laporan-bpk-ri.show', $laporan))
                ->assertOk()
                ->assertSee('Download');
        }
    }

    public function test_ekspor_matrik_temuan_mengikuti_format_matriks_pemantauan_bpk(): void
    {
        $temuan = $this->buatTemuan();
        $temuan->update(['jumlah_temuan' => 2]);
        $temuan->rekomendasis()->orderBy('id')->first()->update(['jml_sesuai' => 1, 'nilai_sesuai' => 150000, 'kesimpulan' => 'Sesuai', 'nilai_penyetoran' => 150000]);

        $response = $this->actingAs($this->pengelola)
            ->get(route('laporan-bpk-ri.download', ['matrik-temuan', 'tahun' => 2023]))
            ->assertOk();
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getSheet(0);

        $this->assertSame('MATRIKS PEMANTAUAN TINDAK LANJUT', $sheet->getCell('A1')->getValue());
        $this->assertSame('Lampiran 1', $sheet->getCell('R1')->getValue());
        $this->assertSame('Laporan Keuangan', $sheet->getCell('A2')->getValue());
        $this->assertSame(['Temuan Pemeriksaan', 'Rekomendasi', 'Hasil Pemantauan Tindak Lanjut', 'Kesimpulan'], [$sheet->getCell('B5')->getValue(), $sheet->getCell('E5')->getValue(), $sheet->getCell('I5')->getValue(), $sheet->getCell('Q5')->getValue()]);
        $this->assertSame(['Sesuai', 'Belum Sesuai', 'Belum Ditindaklanjuti'], [$sheet->getCell('I6')->getValue(), $sheet->getCell('K6')->getValue(), $sheet->getCell('M6')->getValue()]);
        $this->assertSame('18', $sheet->getCell('R8')->getValue());
        $this->assertContains('A9:A10', array_keys($sheet->getMergeCells()));

        $this->assertSame('Pencatatan PAD belum memadai', $sheet->getCell('B9')->getValue());
        $this->assertEquals([2, 1500000, 'uraian 1', 200000], [$sheet->getCell('C9')->getValue(), $sheet->getCell('D9')->getValue(), $sheet->getCell('E9')->getValue(), $sheet->getCell('G9')->getValue()]);
        $this->assertEquals([1, 150000, 'Sesuai', 150000], [$sheet->getCell('I9')->getValue(), $sheet->getCell('J9')->getValue(), $sheet->getCell('Q9')->getValue(), $sheet->getCell('R9')->getValue()]);
        // Data lama tanpa Jml/Nilai per status: memakai status dan nilai rekomendasinya.
        $this->assertEquals([1, 500000], [$sheet->getCell('M10')->getValue(), $sheet->getCell('N10')->getValue()]);

        $this->assertSame('Jumlah', $sheet->getCell('B11')->getValue());
        $this->assertSame('=SUM(G9:G10)', $sheet->getCell('G11')->getValue());
        $this->assertEquals(700000, $sheet->getCell('G11')->getCalculatedValue());
    }

    public function test_matrik_temuan_dan_rencana_aksi_dikelompokkan_per_sub_objek(): void
    {
        $this->buatTemuan();
        $laporan = app(LaporanBpkRi::class);

        $grup = $laporan->susun('matrik-temuan', ['tahun' => 2023])['data']['grup'];
        $this->assertSame(['Pendapatan', 'Sistem pengendalian intern'], $grup->keys()->all());
        $this->assertCount(1, $grup['Pendapatan']);
        $this->assertCount(0, $grup['Sistem pengendalian intern']);

        $this->assertCount(0, $laporan->susun('matrik-temuan', ['tahun' => 2023, 'nama_sub_objek' => 'Sistem pengendalian intern'])['data']['grup']->flatten(1));

        $this->actingAs($this->pengelola)
            ->get(route('laporan-bpk-ri.show', ['matriks-rencana-aksi', 'tahun' => 2023]))
            ->assertSee('RENCANA AKSI (ACTION PLAN)')
            ->assertSee('Setor ke kas daerah')
            ->assertSee('Desember 2023');
    }

    public function test_daftar_kerugian_menghitung_nilai_tindak_lanjut_dan_sisa(): void
    {
        $this->buatTemuan();
        $this->buatTemuan('LKPD LAIN');

        $grup = app(LaporanBpkRi::class)->susun('daftar-kerugian', ['objek_pemeriksaan' => 'LKPD TA 2023'])['data']['grup'];

        // Nilai kerugian = Σ Nilai Rekomendasi (200.000 + 500.000), bukan Nilai Temuan 1.500.000; Sisa = Nilai − Setor.
        $this->assertSame(['nilai' => 700000.0, 'tindak_lanjut' => 200000.0, 'setor' => 0.0, 'sisa' => 700000.0], $grup['Pendapatan']['jumlah']);
    }

    public function test_daftar_kerugian_kolom_setor_semester_bukti_dan_lhp_digabung(): void
    {
        Storage::fake('local');
        $temuan = $this->buatTemuan();
        [$rek1, $rek2] = $temuan->rekomendasis()->orderBy('id')->get()->all();
        $rek1->update(['nilai_penyetoran' => 200000, 'tanggal_setor' => '2023-03-15']);
        $rek2->update(['nilai_penyetoran' => 100000, 'tanggal_setor' => '2023-08-01']);
        $rek1->documents()->create([
            'document_type' => Document::JENIS_TL_BPK, 'file_name' => 'bukti-setor.pdf', 'keterangan' => 'STS Maret',
            'file_path' => 'bpk-tindak-lanjut/bukti-setor.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10, 'disk' => 'local',
        ]);
        $foto = $rek1->documents()->create([
            'document_type' => Document::JENIS_TL_BPK, 'file_name' => 'foto-bukti.jpg', 'keterangan' => 'Foto bukti setor',
            'file_path' => 'bpk-tindak-lanjut/foto-bukti.jpg', 'mime_type' => 'image/jpeg', 'file_size' => 10, 'disk' => 'local',
        ]);
        Storage::disk('local')->put($foto->file_path, 'gambar');
        // Temuan kedua pada LHP yang sama → sel Nomor & Tgl LHP digabung.
        $temuan->subObjek->temuans()->create(['judul_temuan' => 'Temuan kedua', 'nilai_temuan' => 50000])
            ->rekomendasis()->create(['uraian_rekomendasi' => 'x', 'nilai_rekomendasi' => 50000, 'status' => 'belum_ditindaklanjuti']);

        $baris = app(LaporanBpkRi::class)->susun('daftar-kerugian', [])['data']['grup']['Pendapatan']['baris'];
        $this->assertSame([3, 0], $baris->pluck('rentang_lhp')->all());
        $this->assertSame([200000.0, 100000.0], $baris[0]['rincian']->pluck('setor')->all());
        $this->assertSame([0.0, 400000.0], $baris[0]['rincian']->pluck('sisa')->all());
        $this->assertSame(['Semester I 2023', 'Semester II 2023'], $baris[0]['rincian']->pluck('semester')->all());

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', 'daftar-kerugian'))
            ->assertOk()
            ->assertSeeInOrder(['NAMA TEMUAN', 'SETOR (Rp)', 'SISA (Rp)', 'TGL SETOR', 'SEMESTER', 'BUKTI'])
            ->assertSee('rowspan="3"', false)
            ->assertSee('15 Maret 2023')
            ->assertSee('Semester II 2023')
            ->assertSee('bukti-setor.pdf')
            ->assertSee(route('lhp-bpk-ri.berkas.pratinjau', $rek1->documents()->firstOrFail()->id), false)
            ->assertSee('target="_blank" rel="noopener"', false)
            ->assertSee('<img src="'.route('lhp-bpk-ri.berkas.pratinjau', $foto->id).'"', false)
            ->assertSee('aria-label="Perbesar foto-bukti.jpg"', false)
            ->assertSee('aria-label="Unduh foto-bukti.jpg"', false)
            ->assertSee('href="'.route('lhp-bpk-ri.berkas.unduh', $foto->id).'"', false)
            ->assertSee('STS Maret');

        $pratinjauFoto = $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.berkas.pratinjau', $foto->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertStreamedContent('gambar');
        $this->assertStringStartsWith('inline;', $pratinjauFoto->headers->get('Content-Disposition'));

        $respons = $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', 'daftar-kerugian'))->assertOk();
        $lembar = IOFactory::load($respons->baseResponse->getFile()->getPathname())->getActiveSheet();
        $kepala = null;
        foreach ($lembar->getRowIterator() as $row) {
            if ($lembar->getCell('B'.$row->getRowIndex())->getValue() === 'NOMOR & TGL LHP') {
                $kepala = $row->getRowIndex();
                break;
            }
        }
        $this->assertNotNull($kepala);
        $this->assertSame('BUKTI (EVIDENCE & KETERANGAN)', $lembar->getCell("M{$kepala}")->getValue());
        $data = $kepala + 2;
        $this->assertContains('B'.$data.':B'.($data + 2), array_keys($lembar->getMergeCells()));
        $this->assertSame(200000, (int) $lembar->getCell("I{$data}")->getValue());
        $this->assertSame('400,000.00', $lembar->getCell('J'.($data + 1))->getFormattedValue());
        $this->assertStringContainsString('bukti-setor.pdf — STS Maret', (string) $lembar->getCell("M{$data}")->getValue());
    }

    public function test_daftar_kerugian_membaca_setoran_dari_nilai_sesuai_bila_penyetoran_kosong(): void
    {
        $temuan = $this->buatTemuan();
        $temuan->rekomendasis()->delete();
        $rekomendasi = $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'uraian panjang rekomendasi', 'nilai_rekomendasi' => 27951399.97, 'status' => 'belum_ditindaklanjuti',
            'jml_belum_ditindaklanjuti' => 1, 'nilai_sesuai' => 20000000, 'nilai_belum_sesuai' => 7951399.97,
        ]);
        $jumlah = fn (): array => app(LaporanBpkRi::class)->susun('daftar-kerugian', [])['data']['grup']['Pendapatan']['jumlah'];

        $this->assertSame(['nilai' => 27951399.97, 'tindak_lanjut' => 20000000.0, 'setor' => 20000000.0, 'sisa' => 7951399.97], $jumlah());

        // Nilai Penyetoran yang diisi tetap diutamakan.
        $rekomendasi->update(['nilai_penyetoran' => 5000000]);
        $this->assertSame(5000000.0, $jumlah()['setor']);

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', 'daftar-kerugian'))
            ->assertDontSee('RINCIAN TEMUAN')
            ->assertDontSee('uraian panjang rekomendasi');
    }

    public function test_tanggal_setor_dengan_tahun_salah_ditolak(): void
    {
        $temuan = $this->buatTemuan();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.rekomendasi.store', $temuan->id), [
                'uraian_rekomendasi' => 'x', 'nilai_rekomendasi' => '0', 'status' => 'sesuai', 'tanggal_setor' => '0001-12-18',
            ])
            ->assertSessionHasErrors(['tanggal_setor' => 'Tanggal Setor tidak benar. Periksa tahunnya (harus 4 angka, mis. 2026).']);
    }

    public function test_daftar_kerugian_satu_baris_per_paket_dengan_penyedia(): void
    {
        $temuan = $this->buatTemuan();
        $temuan->rekomendasis()->orderBy('id')->firstOrFail()->sinkronPaket([
            ['nama_paket' => 'Semenisasi Gang Manggis', 'nama_penyedia' => 'CV Maju', 'nilai' => 150000],
            ['nama_paket' => 'Jembatan Ujoh Bilang', 'nama_penyedia' => 'PT Jaya', 'nilai' => 50000],
        ]);
        $temuan->subObjek->temuans()->create(['judul_temuan' => 'Temuan kedua', 'nilai_temuan' => 0, 'paket_pekerjaan' => 'Paket lama'])
            ->rekomendasis()->create(['uraian_rekomendasi' => 'x', 'nilai_rekomendasi' => 1000, 'status' => 'belum_ditindaklanjuti']);

        $grup = app(LaporanBpkRi::class)->susun('daftar-kerugian', [])['data']['grup']['Pendapatan'];
        $this->assertSame([4, 0], $grup['baris']->pluck('rentang_lhp')->all());
        $this->assertSame(701000.0, $grup['jumlah']['nilai']);

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', 'daftar-kerugian'))
            ->assertOk()
            ->assertSeeInOrder(['NAMA PENYEDIA', 'Semenisasi Gang Manggis', 'CV Maju', '150.000', 'Jembatan Ujoh Bilang', 'PT Jaya', '50.000', 'Paket lama']);

        $respons = $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', 'daftar-kerugian'))->assertOk();
        $baris = collect(IOFactory::load($respons->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, false, false));
        $paketKedua = $baris->first(fn (array $sel): bool => $sel[4] === 'Jembatan Ujoh Bilang');
        $this->assertSame(['PT Jaya', 50000], [$paketKedua[5], (int) $paketKedua[6]]);
        $jumlah = $baris->first(fn (array $sel): bool => $sel[0] === 'Jumlah');
        $this->assertSame(701000, (int) $jumlah[6]);
    }

    public function test_daftar_kerugian_merinci_setoran_per_paket_tanpa_rekomendasi_administrasi(): void
    {
        $temuan = $this->buatTemuan();
        $temuan->rekomendasis()->delete();
        $rekomendasi = $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => 58933782.80, 'status' => 'belum_sesuai', 'jml_belum_sesuai' => 1,
            'nilai_sesuai' => 20000000, 'nilai_belum_sesuai' => 38933782.80, 'tanggal_setor' => '2026-12-18',
        ]);
        $paket = [
            ['nama_paket' => 'Gang Manggis', 'nama_penyedia' => 'CV MH Jaya', 'nilai' => 27951399.97],
            ['nama_paket' => 'Pemukiman RT 06', 'nama_penyedia' => 'CV Sanary', 'nilai' => 5492549.84],
            ['nama_paket' => 'Gang Sebenaq', 'nama_penyedia' => 'CV Tevara', 'nilai' => 25489832.99],
        ];
        $rekomendasi->sinkronPaket($paket);
        // Administrasi: rekomendasi tanpa nilai, dan temuan yang seluruhnya administrasi.
        $temuan->rekomendasis()->create(['uraian_rekomendasi' => 'Buat surat', 'nilai_rekomendasi' => 0, 'status' => 'belum_sesuai']);
        $temuan->subObjek->temuans()->create(['judul_temuan' => 'Temuan administrasi', 'nilai_temuan' => 0])
            ->rekomendasis()->create(['uraian_rekomendasi' => 'Surat perintah', 'nilai_rekomendasi' => 0, 'status' => 'belum_sesuai']);
        $grup = fn (): array => app(LaporanBpkRi::class)->susun('daftar-kerugian', [])['data']['grup']['Pendapatan'];

        // Setoran belum dirinci: tidak hilang dan tidak ditebak milik paket mana.
        $hasil = $grup();
        $this->assertCount(1, $hasil['baris']);
        $this->assertSame([0.0, 0.0, 0.0, 20000000.0], $hasil['baris'][0]['rincian']->pluck('setor')->all());
        $this->assertSame(['Setoran belum dirinci per paket'], $hasil['baris'][0]['rincian'][3]['paket']);
        $this->assertSame(38933782.8, $hasil['jumlah']['sisa']);

        // Setelah dirinci: Sesuai, Setor, Sisa, tanggal, dan semester milik masing-masing paket.
        $paket[0] += ['sesuai' => 27951400, 'setor' => 27951400, 'tgl_setor' => '2026-05-18'];
        $paket[1] += ['sesuai' => 5492550, 'tgl_setor' => '2026-08-01'];
        $rekomendasi->sinkronPaket($paket);
        $rekomendasi->update(LhpBpkRiTemuanRekomendasi::turunanPaket($rekomendasi->pakets()->get()));
        $hasil = $grup();
        $rincian = $hasil['baris'][0]['rincian'];
        $this->assertSame([27951400.0, 5492550.0, 0.0], $rincian->pluck('setor')->all());
        $this->assertSame([-0.03, -0.16, 25489832.99], $rincian->pluck('sisa')->all());
        $this->assertSame(['Semester I 2026', 'Semester II 2026', null], $rincian->pluck('semester')->all());
        $this->assertSame(['nilai' => 58933782.8, 'tindak_lanjut' => 33443950.0, 'setor' => 33443950.0, 'sisa' => 25489832.8], $hasil['jumlah']);
        $this->assertSame(['33443950.00', '2026-08-01'], [$rekomendasi->nilai_penyetoran, $rekomendasi->tanggal_setor->toDateString()]);

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', 'daftar-kerugian'))
            ->assertOk()
            ->assertDontSee('NILAI PAKET')
            ->assertDontSee('Temuan administrasi')
            ->assertSeeInOrder(['NILAI REKOMENDASI (Rp)', 'Gang Manggis', '27.951.399,97', '27.951.400,00', '(0,03)', '18 Mei 2026', 'Semester I 2026', 'Pemukiman RT 06', '(0,16)', 'Gang Sebenaq', '25.489.832,99']);
        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', 'daftar-kerugian'))->assertOk();
    }

    public function test_drtlhp_per_objek_pemeriksaan_dan_semester(): void
    {
        $this->buatTemuan();
        $this->buatTemuan('LKPD TA 2014', 2014, '2014-05-01');
        $laporan = app(LaporanBpkRi::class);

        $data = $laporan->susun('drtlhp', ['tahun' => 2023, 'semester' => 2])['data'];
        $this->assertSame(['LKPD TA 2014', 'LKPD TA 2023'], $data['baris']->pluck('objek')->all());
        $this->assertSame(0, $data['baris'][0]['ringkas']['temuan_jumlah']);
        $this->assertSame(1, $data['total']['temuan_jumlah']);
        $this->assertSame(700000.0, $data['total']['rekomendasi_nilai']);
        $this->assertSame(['jumlah' => 1, 'nilai' => 200000.0], $data['total']['status']['sesuai']);
        $this->assertSame(50.0, $data['persentase']['sesuai']);

        $this->assertSame(0, $laporan->susun('drtlhp', ['tahun' => 2023, 'semester' => 1])['data']['total']['temuan_jumlah']);
    }

    public function test_rekapitulasi_per_tahun(): void
    {
        $this->buatTemuan();
        $this->buatTemuan('LKPD TA 2014', 2014, '2014-05-01');

        $baris = app(LaporanBpkRi::class)->susun('rekapitulasi', [])['data']['baris'];

        $this->assertSame([2023, 2014], $baris->keys()->all());
    }

    public function test_drtlhp_rekapitulasi_dan_matrik_memakai_jml_nilai_dan_setoran_yang_sama(): void
    {
        $temuan = $this->buatTemuan();
        $temuan->rekomendasis()->delete();
        $temuan->update(['jumlah_temuan' => 2]);
        $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'uraian', 'nilai_rekomendasi' => 27951399.97, 'status' => 'sesuai', 'jumlah_rekomendasi' => 3,
            'jml_sesuai' => 2, 'jml_belum_sesuai' => 1, 'nilai_sesuai' => 20000000, 'nilai_belum_sesuai' => 7951399.97,
        ]);
        $laporan = app(LaporanBpkRi::class);

        foreach ([$laporan->susun('drtlhp', ['tahun' => 2023, 'semester' => 2])['data'], $laporan->susun('rekapitulasi', [])['data']] as $data) {
            $this->assertSame(2, $data['total']['temuan_jumlah']);
            $this->assertSame(3, $data['total']['rekomendasi_jumlah']);
            $this->assertSame(['jumlah' => 2, 'nilai' => 20000000.0], $data['total']['status']['sesuai']);
            $this->assertSame(['jumlah' => 1, 'nilai' => 7951399.97], $data['total']['status']['belum_sesuai']);
            $this->assertSame(66.67, $data['persentase']['sesuai']);
        }

        // Kolom 18 kosong: Matrik Temuan (web & Excel) memakai Nilai Sesuai, sama dengan Setor di Daftar Kerugian.
        $html = $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', ['matrik-temuan', 'tahun' => 2023]))->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, '20.000.000'));
        $berkas = $this->get(route('laporan-bpk-ri.download', ['matrik-temuan', 'tahun' => 2023]))->baseResponse->getFile()->getPathname();
        $kolomSetor = collect(IOFactory::load($berkas)->getActiveSheet()->rangeToArray('R1:R40', null, false, false))->flatten();
        $this->assertTrue($kolomSetor->contains(fn ($nilai): bool => is_numeric($nilai) && (float) $nilai === 20000000.0));
    }

    public function test_peringatan_jml_dan_nilai_per_status_tidak_cocok(): void
    {
        $temuan = $this->buatTemuan();
        $temuan->rekomendasis()->delete();
        $rekomendasi = $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'uraian', 'nilai_rekomendasi' => 27951399.97, 'status' => 'belum_ditindaklanjuti', 'jumlah_rekomendasi' => 1,
            'jml_belum_ditindaklanjuti' => 1, 'nilai_sesuai' => 20000000, 'nilai_belum_sesuai' => 7951399.97,
        ]);
        $halaman = fn () => $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.rekomendasi.index', $temuan->id))->assertOk();

        $this->assertCount(1, $rekomendasi->peringatanPemantauan());
        $halaman()->assertSee('Jml "Belum Ditindaklanjuti" terisi, tetapi nilainya 0');

        // Sudah disetor sebagian dan berstatus Belum Sesuai: isian yang wajar, tanpa peringatan.
        $rekomendasi->update(['jml_belum_ditindaklanjuti' => 0, 'jml_belum_sesuai' => 1]);
        $this->assertSame([], $rekomendasi->peringatanPemantauan());
        $halaman()->assertDontSee('Periksa hasil pemantauan');

        $rekomendasi->update(['jml_sesuai' => 1, 'nilai_sesuai' => 1]);
        $this->assertCount(2, $rekomendasi->peringatanPemantauan());
    }

    public function test_download_laporan_bpk_menghasilkan_excel(): void
    {
        $this->buatTemuan();

        foreach (array_keys(LaporanBpkRi::DAFTAR) as $laporan) {
            $response = $this->actingAs($this->pengelola)
                ->get(route('laporan-bpk-ri.download', [$laporan, 'tahun' => 2023]))
                ->assertOk()
                ->assertDownload();

            $isi = collect(IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, false, false))->flatten();
            $this->assertTrue($isi->contains(fn ($nilai) => is_string($nilai) && str_contains($nilai, 'Pencatatan PAD') || $nilai === 'LKPD TA 2023' || $nilai === 2023), $laporan);
        }
    }

    public function test_tombol_download_23_di_data_lhp_bpk(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.index'))
            ->assertSee('action="'.route('laporan-bpk-ri.download', 'matrik-temuan').'"', false)
            ->assertSee('name="tahun" value="2023"', false)
            ->assertSee('-- Semua OPD --')
            ->assertDontSee(route('laporan-bpk-ri.download', 'daftar-kerugian'), false)
            ->assertSee('Download (2.3)');
    }

    public function test_download_matriks_dapat_difilter_per_opd(): void
    {
        $temuan = $this->buatTemuan();
        $opdLhp = Opd::findOrFail(Opd::value('id'));
        $opdLain = Opd::create(['kode' => '9.99.0.00.0.00.01.0000', 'nama' => 'DINAS UJI OPD LAIN', 'is_active' => true]);
        $temuan->rekomendasis()->orderByDesc('id')->first()->update(['opd_id' => $opdLain->id]);

        $lain = $temuan->subObjek->temuans()->create(['judul_temuan' => 'Temuan khusus OPD LHP', 'nilai_temuan' => 300000]);
        $lain->rekomendasis()->create(['uraian_rekomendasi' => 'uraian 3', 'nilai_rekomendasi' => 300000, 'status' => 'sesuai']);

        // Pilihan OPD di halaman Data LHP hanya OPD yang punya data pada tahun aktif.
        $this->assertEqualsCanonicalizing([$opdLhp->id, $opdLain->id], LaporanBpkRi::pilihanOpd(2023)->keys()->all());
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.index'))->assertSee($opdLain->kode_nama);

        $isi = function (array $query): array {
            $respons = $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', ['matrik-temuan', ...$query]))->assertOk();

            return IOFactory::load($respons->baseResponse->getFile()->getPathname())->getSheet(0)->toArray(null, false, false);
        };
        $teks = fn (array $baris): string => collect($baris)->flatten()->filter()->implode('|');

        $semua = $teks($isi(['tahun' => 2023]));
        $this->assertStringContainsString('uraian 1', $semua);
        $this->assertStringContainsString('uraian 2', $semua);
        $this->assertStringContainsString('uraian 3', $semua);

        // Rekomendasi tanpa OPD sendiri mengikuti OPD LHP.
        $milikLhp = $teks($isi(['tahun' => 2023, 'opd_id' => $opdLhp->id]));
        $this->assertStringContainsString('uraian 1', $milikLhp);
        $this->assertStringContainsString('uraian 3', $milikLhp);
        $this->assertStringNotContainsString('uraian 2', $milikLhp);

        // Nama OPD: kolom S per rekomendasi, dan baris 3 bila satu OPD dipilih.
        $lembarSemua = $isi(['tahun' => 2023]);
        $this->assertSame('OPD Penanggung Jawab', $lembarSemua[4][18]);
        $this->assertNull($lembarSemua[2][0]);
        $this->assertEqualsCanonicalizing([$opdLhp->nama, $opdLain->nama, $opdLhp->nama], array_values(array_filter(array_column(array_slice($lembarSemua, 8, 3), 18))));
        $lembarLain = $isi(['tahun' => 2023, 'opd_id' => $opdLain->id]);
        $this->assertSame('OPD Penanggung Jawab: DINAS UJI OPD LAIN', $lembarLain[2][0]);
        $this->assertSame('DINAS UJI OPD LAIN', $lembarLain[8][18]);

        $milikLain = $teks($isi(['tahun' => 2023, 'opd_id' => $opdLain->id]));
        $this->assertStringContainsString('uraian 2', $milikLain);
        $this->assertStringNotContainsString('uraian 1', $milikLain);
        $this->assertStringNotContainsString('Temuan khusus OPD LHP', $milikLain);

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', ['matrik-temuan', 'opd_id' => $opdLain->id]))
            ->assertOk()->assertSee('OPD Penanggung Jawab')->assertSee('uraian 2')->assertDontSee('uraian 1');
    }

    public function test_laporan_dapat_dicetak_per_status_tindak_lanjut(): void
    {
        $temuan = $this->buatTemuan();
        // Terbagi ke dua status (Jml): ikut tampil di kedua pilihan.
        $temuan->rekomendasis()->create(['uraian_rekomendasi' => 'uraian terbagi', 'nilai_rekomendasi' => 100, 'status' => 'sesuai', 'jumlah_rekomendasi' => 2, 'jml_sesuai' => 1, 'jml_belum_sesuai' => 1]);
        $harapan = [
            '' => ['uraian 1', 'uraian 2', 'uraian terbagi'],
            'sesuai' => ['uraian 1', 'uraian terbagi'],
            'belum_sesuai' => ['uraian terbagi'],
            'belum_ditindaklanjuti' => ['uraian 2'],
            'tddas' => [],
        ];

        foreach ($harapan as $status => $uraian) {
            $parameter = ['matrik-temuan', 'tahun' => 2023, 'status_tl' => $status];
            $halaman = $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', $parameter))->assertOk();
            $berkas = $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', $parameter))->assertOk();
            $excel = collect(IOFactory::load($berkas->baseResponse->getFile()->getPathname())->getSheet(0)->toArray(null, false, false))->flatten()->filter()->implode('|');
            foreach ($harapan[''] as $teks) {
                in_array($teks, $uraian, true) ? $halaman->assertSee($teks) : $halaman->assertDontSee($teks);
                $this->assertSame(in_array($teks, $uraian, true), str_contains($excel, $teks), "{$status}: {$teks}");
            }
        }

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', ['daftar-kerugian', 'status_tl' => 'belum_ditindaklanjuti']))
            ->assertOk()
            ->assertSee('STATUS TINDAK LANJUT: BELUM DITINDAKLANJUTI')
            ->assertSee('Sulit Ditindaklanjuti')
            ->assertSee('500.000')
            ->assertDontSee('200.000');
        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', ['matrik-temuan', 'status_tl' => 'x']))->assertSessionHasErrors('status_tl');
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.index'))->assertSee('name="status_tl"', false);
    }

    public function test_daftar_kerugian_dapat_difilter_per_opd(): void
    {
        $temuan = $this->buatTemuan();
        $opdLain = Opd::create(['kode' => '9.99.0.00.0.00.01.0000', 'nama' => 'DINAS UJI OPD LAIN', 'is_active' => true]);
        $temuan->rekomendasis()->orderByDesc('id')->first()->update(['opd_id' => $opdLain->id, 'nilai_penyetoran' => 75000]);

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', 'daftar-kerugian'))
            ->assertOk()->assertSee('OPD Penanggung Jawab')->assertSee('DINAS UJI OPD LAIN')->assertSee('700.000');

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', ['daftar-kerugian', 'opd_id' => $opdLain->id]))
            ->assertOk()
            ->assertSee('OPD PENANGGUNG JAWAB: DINAS UJI OPD LAIN')
            ->assertSee('500.000')
            ->assertDontSee('700.000')
            ->assertSee('75.000');

        $grup = app(LaporanBpkRi::class)->susun('daftar-kerugian', ['opd_id' => $opdLain->id])['data']['grup'];
        $this->assertSame(75000.0, $grup['Pendapatan']['jumlah']['setor']);

        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', ['daftar-kerugian', 'opd_id' => $opdLain->id]))->assertOk();
    }

    public function test_menu_matriks_rencana_aksi_tidak_tampil_di_navbar(): void
    {
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.index'))
            ->assertOk()
            ->assertSee('Rekapitulasi Hasil Pemantauan TLHP BPK')
            ->assertDontSee('Matriks Rencana Aksi')
            ->assertDontSee(route('laporan-bpk-ri.show', 'matriks-rencana-aksi'), false);
    }
}
