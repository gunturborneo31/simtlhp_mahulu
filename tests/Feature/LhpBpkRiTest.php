<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\LhpBpkRi;
use App\Models\LhpBpkRiLhp;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Models\Opd;
use App\Models\Role;
use App\Models\User;
use App\Services\VersiData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class LhpBpkRiTest extends TestCase
{
    use RefreshDatabase;

    private User $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->pengelola = $this->buatUser('Pengelola Data');
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->value('id'),
            'tahun_aktif' => 2023,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'nomor_st' => '800/001/BPK RI-LKPD/IV/2015',
            'tanggal_st' => '2023-11-11',
            'tanggal_mulai_st' => '2023-11-11',
            'tanggal_berakhir_st' => '2023-11-30',
            'perihal_surat_tugas' => 'Melakukan pemeriksaan LKPD Kabupaten Mahakam Ulu TA 2015',
            'objek_pemeriksaan' => 'LKPD TA 2015',
            'ketua_tim' => 'Budi',
            'anggota' => ['Ani', '', 'Citra'],
            'lhp' => [
                ['nomor_lhp' => '8.A/LHP/XIX.SMD/V/2015', 'tanggal_lhp' => '2023-11-12', 'opd_id' => Opd::value('id'), 'judul_laporan' => 'Laporan Keuangan', 'tahun_pemeriksaan' => 2023],
                ['nomor_lhp' => '8.B/LHP/XIX.SMD/V/2015', 'tanggal_lhp' => '2023-11-12', 'opd_id' => Opd::value('id'), 'judul_laporan' => 'Sistem Pengendalian Intern', 'tahun_pemeriksaan' => 2023],
            ],
            ...$overrides,
        ];
    }

    private function buatSt(): LhpBpkRi
    {
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payload());

        return LhpBpkRi::latest('id')->firstOrFail();
    }

    public function test_pengelola_dapat_menambah_st_dengan_anggota_dan_beberapa_lhp(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload())
            ->assertRedirect(route('lhp-bpk-ri.index'))
            ->assertSessionHas('success', 'Data LHP BPK RI berhasil ditambahkan!');

        $st = LhpBpkRi::firstOrFail();
        $this->assertSame('LKPD TA 2015', $st->objek_pemeriksaan);
        $this->assertSame(['Ani', 'Citra'], $st->anggotas()->orderBy('id')->pluck('nama')->all());
        $this->assertSame(2, $st->lhps()->count());
        $this->assertSame($this->pengelola->id, $st->created_by);
    }

    public function test_tanggal_berakhir_tidak_boleh_sebelum_tanggal_mulai(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['tanggal_berakhir_st' => '2023-11-01']))
            ->assertSessionHasErrors('tanggal_berakhir_st');
    }

    public function test_st_wajib_memiliki_minimal_satu_lhp(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['lhp' => []]))
            ->assertSessionHasErrors('lhp');
    }

    public function test_index_menampilkan_data_sesuai_tahun_aktif(): void
    {
        $this->buatSt();
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payload([
            'nomor_st' => 'ST-TAHUN-LAIN',
            'lhp' => [['nomor_lhp' => 'X', 'tanggal_lhp' => '2020-01-01', 'opd_id' => Opd::value('id'), 'tahun_pemeriksaan' => 2020]],
        ]));

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.index'))
            ->assertOk()
            ->assertSee('BPK RI PERWAKILAN PROVINSI KALIMANTAN TIMUR')
            ->assertSee('800/001/BPK RI-LKPD/IV/2015')
            ->assertSee('8.A/LHP/XIX.SMD/V/2015')
            ->assertDontSee('ST-TAHUN-LAIN');
    }

    public function test_edit_memperbarui_lhp_lama_menambah_baru_dan_menghapus_yang_dibuang(): void
    {
        $st = $this->buatSt();
        [$lhpPertama, $lhpKedua] = $st->lhps()->orderBy('id')->get()->all();
        $lhpKedua->subObjeks()->create(['nama_sub_objek' => 'Akan ikut terhapus']);

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))->assertOk()->assertSee($lhpPertama->nomor_lhp);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.update', $st->id), $this->payload([
                'anggota' => ['Dodi'],
                'lhp' => [
                    ['id' => $lhpPertama->id, 'nomor_lhp' => 'NOMOR-REVISI', 'tanggal_lhp' => '2023-11-12', 'opd_id' => Opd::value('id'), 'tahun_pemeriksaan' => 2023],
                    ['nomor_lhp' => 'LHP-BARU', 'tanggal_lhp' => '2023-11-20', 'opd_id' => Opd::value('id'), 'tahun_pemeriksaan' => 2023],
                ],
            ]))
            ->assertRedirect(route('lhp-bpk-ri.index'));

        $this->assertSame('NOMOR-REVISI', $lhpPertama->refresh()->nomor_lhp);
        $this->assertDatabaseMissing('lhp_bpk_ri_lhps', ['id' => $lhpKedua->id]);
        $this->assertDatabaseMissing('lhp_bpk_ri_sub_objeks', ['nama_sub_objek' => 'Akan ikut terhapus']);
        $this->assertDatabaseHas('lhp_bpk_ri_lhps', ['lhp_bpk_ri_id' => $st->id, 'nomor_lhp' => 'LHP-BARU']);
        $this->assertSame(['Dodi'], $st->anggotas()->pluck('nama')->all());
    }

    public function test_id_lhp_milik_st_lain_tidak_bisa_diubah(): void
    {
        $stLain = $this->buatSt();
        $lhpLain = $stLain->lhps()->firstOrFail();
        $st = $this->buatSt();

        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.update', $st->id), $this->payload([
            'lhp' => [['id' => $lhpLain->id, 'nomor_lhp' => 'DIBAJAK', 'tanggal_lhp' => '2023-11-12', 'opd_id' => Opd::value('id'), 'tahun_pemeriksaan' => 2023]],
        ]));

        $this->assertNotSame('DIBAJAK', $lhpLain->refresh()->nomor_lhp);
        $this->assertSame($stLain->id, $lhpLain->lhp_bpk_ri_id);
    }

    public function test_hapus_st_ikut_menghapus_lhp(): void
    {
        $st = $this->buatSt();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-bpk-ri.destroy', $st->id))
            ->assertRedirect(route('lhp-bpk-ri.index'));

        $this->assertDatabaseCount('lhp_bpk_ris', 0);
        $this->assertDatabaseCount('lhp_bpk_ri_lhps', 0);
    }

    public function test_simpan_sub_objek_dan_temuan_sekaligus(): void
    {
        $lhp = $this->buatSt()->lhps()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.sub-objek.simpan', $lhp->id), [
                'sub_objek' => [
                    0 => [
                        'nama_sub_objek' => 'Kepatuhan terhadap Ketentuan Peraturan Perundang-undangan',
                        'temuan' => [
                            3 => ['judul_temuan' => 'Kelebihan bayar', 'nilai_temuan' => '1.250.000', 'paket_pekerjaan' => 'Jalan A'],
                        ],
                    ],
                    2 => ['nama_sub_objek' => 'Laporan Keuangan'],
                ],
            ])
            ->assertRedirect(route('lhp-bpk-ri.sub-objek', $lhp->id))
            ->assertSessionHas('success', 'Data Sub Objek Pemeriksaan berhasil disimpan!');

        $this->assertSame(2, $lhp->subObjeks()->count());
        $temuan = $lhp->subObjeks()->where('nama_sub_objek', 'like', 'Kepatuhan%')->firstOrFail()->temuans()->firstOrFail();
        $this->assertSame('1250000.00', $temuan->nilai_temuan);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.sub-objek', $lhp->id))
            ->assertOk()
            ->assertSee('Data Sub Objek Pemeriksaan')
            ->assertSee('Kelebihan bayar')
            ->assertSee('1.250.000');
    }

    public function test_simpan_sub_objek_tidak_pernah_mengubah_atau_menghapus_temuan_tersimpan(): void
    {
        $lhp = $this->buatSt()->lhps()->firstOrFail();
        $kelompok = $lhp->subObjeks()->create(['nama_sub_objek' => 'Lama']);
        $temuan = $kelompok->temuans()->create(['judul_temuan' => 'Judul dari matriks', 'nilai_temuan' => 148705200.96, 'paket_pekerjaan' => 'X']);
        $kosong = $lhp->subObjeks()->create(['nama_sub_objek' => 'Dihapus']);

        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.sub-objek.simpan', $lhp->id), [
            'sub_objek' => [
                ['id' => $kelompok->id, 'nama_sub_objek' => 'Lama Direvisi', 'temuan' => [
                    ['id' => $temuan->id, 'judul_temuan' => 'Tertimpa', 'nilai_temuan' => '148.705.201', 'paket_pekerjaan' => 'Y'],
                    ['judul_temuan' => 'Temuan baru', 'nilai_temuan' => '1.000,50', 'paket_pekerjaan' => 'Z'],
                ]],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Lama Direvisi', $kelompok->refresh()->nama_sub_objek);
        $this->assertSame(['Judul dari matriks', 'Temuan baru'], $kelompok->temuans()->orderBy('id')->pluck('judul_temuan')->all());
        $this->assertSame(['148705200.96', '1000.50'], $kelompok->temuans()->orderBy('id')->get()->pluck('nilai_temuan')->all());
        $this->assertDatabaseMissing('lhp_bpk_ri_sub_objeks', ['id' => $kosong->id]);

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.sub-objek', $lhp->id))
            ->assertSee('148.705.200,96')
            ->assertDontSee('value="Judul dari matriks"', false);
    }

    public function test_sub_objek_yang_masih_berisi_temuan_tidak_bisa_dihapus(): void
    {
        $lhp = $this->buatSt()->lhps()->firstOrFail();
        $kelompok = $lhp->subObjeks()->create(['nama_sub_objek' => 'Berisi']);
        $kelompok->temuans()->create(['judul_temuan' => 'A', 'nilai_temuan' => 1]);

        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.sub-objek.simpan', $lhp->id), ['sub_objek' => [['nama_sub_objek' => 'Baru']]])
            ->assertSessionHasErrors('sub_objek');

        $this->assertSame(['Berisi'], $lhp->subObjeks()->pluck('nama_sub_objek')->all());
        $this->assertSame(1, $kelompok->temuans()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function isianEdit(LhpBpkRi $st, array $matriks): array
    {
        return [
            'lhp' => $st->lhps()->orderBy('id')->get()->map(fn ($lhp) => ['id' => $lhp->id, ...$lhp->only(['nomor_lhp', 'tahun_pemeriksaan']), 'tanggal_lhp' => $lhp->tanggal_lhp->format('Y-m-d')])->all(),
            'matriks' => json_encode($matriks),
        ];
    }

    public function test_edit_dari_halaman_kedaluwarsa_ditolak_dan_temuan_tidak_terhapus(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::firstOrFail();
        $versi = $this->get(route('lhp-bpk-ri.edit', $st->id))->assertSee('name="_versi"', false)->viewData('versi');

        LhpBpkRiTemuanRekomendasi::firstOrFail()->temuan->subObjek->temuans()->create(['judul_temuan' => 'Ditambah tab lain', 'nilai_temuan' => 0]);

        $this->put(route('lhp-bpk-ri.update', $st->id), [...$this->isianEdit($st, []), '_versi' => $versi])->assertSessionHasErrors('_versi');
        $this->assertDatabaseCount('lhp_bpk_ri_sub_objek_temuans', 2);

        $versi = $this->get(route('lhp-bpk-ri.edit', $st->id))->viewData('versi');
        $this->put(route('lhp-bpk-ri.update', $st->id), [...$this->isianEdit($st, []), '_versi' => $versi])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('lhp_bpk_ri_sub_objek_temuans', 0);
    }

    public function test_matriks_yang_tidak_terbaca_ditolak_dan_tidak_menghapus_temuan(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::firstOrFail();

        $this->put(route('lhp-bpk-ri.update', $st->id), [...$this->isianEdit($st, []), 'matriks' => '{"0":{"id"'])->assertSessionHasErrors('temuan');
        $this->assertDatabaseCount('lhp_bpk_ri_sub_objek_temuans', 1);
    }

    public function test_temuan_dari_lhp_yang_dihapus_berpindah_tanpa_kehilangan_berkas_dan_rencana_aksi(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::firstOrFail();
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $rekomendasi->update(['rencana_aksi' => 'Setor bertahap']);
        $rekomendasi->temuan->subObjek->update(['nama_sub_objek' => 'Pendapatan']);

        $isian = $this->isianEdit($st, [['id' => $rekomendasi->temuan->id, 'lhp' => '0', 'judul_temuan' => 'Pajak MBLB', 'nilai_temuan' => '1.000', 'rekomendasi' => [
            ['id' => $rekomendasi->id, 'uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '1.000'],
        ]]]);
        unset($isian['lhp'][1]);
        $this->put(route('lhp-bpk-ri.update', $st->id), $isian)->assertSessionHasNoErrors();

        $rekomendasi->refresh();
        $this->assertSame('Setor bertahap', $rekomendasi->rencana_aksi);
        $this->assertSame(3, $rekomendasi->berkasTindakLanjut()->count());
        $this->assertSame('Pendapatan', $rekomendasi->temuan->subObjek->nama_sub_objek);
        $this->assertSame('8.A/LHP/XIX.SMD/V/2015', $rekomendasi->temuan->subObjek->lhp->nomor_lhp);
        $this->assertSame(1, $st->lhps()->count());
    }

    public function test_status_di_halaman_rekomendasi_sejalan_dengan_jml_matriks(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::firstOrFail();
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $rekomendasi->update(['jumlah_rekomendasi' => 2, 'jml_belum_ditindaklanjuti' => 2]);
        $url = route('lhp-bpk-ri.rekomendasi.update', [$rekomendasi->temuan->id, $rekomendasi->id]);
        $isian = ['uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '1.000', 'status' => 'sesuai', '_versi' => VersiData::baris($rekomendasi)];

        $this->put($url, $isian)->assertSessionHasNoErrors();
        $rekomendasi->refresh();
        $this->assertSame([2, 0], [$rekomendasi->jml_sesuai, $rekomendasi->jml_belum_ditindaklanjuti]);

        $this->put($url, [...$isian, 'status' => 'tddas'])->assertSessionHasErrors('_versi');
        $this->assertSame('sesuai', $rekomendasi->refresh()->status);

        // Data lama: status dipilih tetapi Jml belum pernah diisi; menyimpan matriks tidak boleh mereset status.
        $rekomendasi->update(['jml_sesuai' => 0]);
        $this->put(route('lhp-bpk-ri.update', $st->id), $this->isianEdit($st, [['id' => $rekomendasi->temuan->id, 'lhp' => '1', 'judul_temuan' => 'Pajak MBLB', 'nilai_temuan' => '1.000', 'rekomendasi' => [
            ['id' => $rekomendasi->id, 'uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '1.000', 'jml_sesuai' => '0'],
        ]]]))->assertSessionHasNoErrors();
        $this->assertSame('sesuai', $rekomendasi->refresh()->status);
    }

    public function test_temuan_wajib_lengkap(): void
    {
        $lhp = $this->buatSt()->lhps()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.sub-objek.simpan', $lhp->id), [
                'sub_objek' => [['nama_sub_objek' => 'A', 'temuan' => [['judul_temuan' => '', 'nilai_temuan' => '', 'paket_pekerjaan' => '']]]],
            ])
            ->assertSessionHasErrors(['sub_objek.0.temuan.0.judul_temuan', 'sub_objek.0.temuan.0.nilai_temuan', 'sub_objek.0.temuan.0.paket_pekerjaan']);

        $this->assertSame(0, $lhp->subObjeks()->count());
    }

    public function test_verifikator_hanya_bisa_melihat(): void
    {
        $lhp = $this->buatSt()->lhps()->firstOrFail();
        $verifikator = $this->buatUser('Verifikator');

        $this->actingAs($verifikator)->get(route('lhp-bpk-ri.index'))->assertOk()->assertDontSee('+ Tambah');
        $this->actingAs($verifikator)->get(route('lhp-bpk-ri.sub-objek', $lhp->id))->assertOk()->assertDontSee('Simpan</button>', false);
        $this->actingAs($verifikator)->get(route('lhp-bpk-ri.create'))->assertForbidden();
        $this->actingAs($verifikator)->post(route('lhp-bpk-ri.store'), $this->payload())->assertForbidden();
        $this->actingAs($verifikator)->put(route('lhp-bpk-ri.sub-objek.simpan', $lhp->id), ['sub_objek' => []])->assertForbidden();
    }

    public function test_dashboard_menghitung_lhp_bpk_ri_tahun_aktif(): void
    {
        $this->buatSt();

        $this->assertSame(2, LhpBpkRiLhp::where('tahun_pemeriksaan', 2023)->count());
        $this->actingAs($this->pengelola)->get(route('dashboard'))->assertOk()->assertSee('2 Data');
    }

    private function fileMatriks(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['MATRIKS PEMANTAUAN TINDAK LANJUT'],
            ['Laporan Hasil Pemeriksaan atas Laporan Keuangan Pemerintah Kabupaten Mahakam Ulu Tahun 2025'],
        ], null, 'A1');
        $sheet->fromArray(range(1, 18), null, 'A8');
        $sheet->fromArray([1, 'Pengelolaan Pajak MBLB Belum Optimal', 1, 157656000, 'a. memproses kekurangan penerimaan', 1, 71828500, 'Data PTL 23 Juni 2026', null, 1325500, 1, '=G9-J9', null, 0, null, 0, 'Belum sesuai', '=85827500+J9'], null, 'A9');
        $sheet->fromArray([null, null, null, null, 'b. meningkatkan pengawasan', 1, 0, 'Surat Perintah', 1], null, 'A10');
        $sheet->fromArray([2, 'Kelebihan Pembayaran Jasa Iklan', 1, 155585650.5, 'a. menyetorkan kelebihan', 1, 0, null, null, null, null, null, 1], null, 'A11');
        $sheet->fromArray([null, 'Jumlah', '=SUM(C9:C11)'], null, 'A12');

        $path = tempnam(sys_get_temp_dir(), 'matriks').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'matriks.xlsx', null, null, true);
    }

    public function test_impor_matriks_membaca_temuan_rekomendasi_dan_hasil_pemantauan(): void
    {
        $respons = $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.impor-matriks'), ['file_matriks' => $this->fileMatriks()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('judul_laporan', 'Laporan Hasil Pemeriksaan atas Laporan Keuangan Pemerintah Kabupaten Mahakam Ulu Tahun 2025')
            ->assertJsonCount(2, 'temuan')
            ->assertJsonCount(2, 'temuan.0.rekomendasi');

        $pertama = $respons->json('temuan.0.rekomendasi.0');
        $this->assertSame('belum_sesuai', $pertama['status']);
        $this->assertEquals(1325500, $pertama['nilai_sesuai']);
        $this->assertEquals(70503000, $pertama['nilai_belum_sesuai']);
        $this->assertEquals(87153000, $pertama['nilai_penyetoran']);
        $this->assertSame('Belum sesuai', $pertama['kesimpulan']);
        $this->assertSame(1, $pertama['jumlah_rekomendasi']);
        $this->assertSame(1, $pertama['jml_belum_sesuai']);
        $this->assertSame(0, $pertama['jml_sesuai']);
        $this->assertSame(1, $respons->json('temuan.0.jumlah_temuan'));
        $this->assertSame('sesuai', $respons->json('temuan.0.rekomendasi.1.status'));
        $this->assertSame('belum_ditindaklanjuti', $respons->json('temuan.1.rekomendasi.0.status'));
        $this->assertEquals(155585650.5, $respons->json('temuan.1.nilai_temuan'));
    }

    public function test_impor_matriks_hanya_untuk_pengelola_dan_file_excel(): void
    {
        $this->actingAs($this->buatUser('Verifikator'))
            ->post(route('lhp-bpk-ri.impor-matriks'), ['file_matriks' => $this->fileMatriks()])
            ->assertForbidden();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.impor-matriks'), ['file_matriks' => UploadedFile::fake()->create('a.pdf', 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file_matriks');
    }

    public function test_tambah_lhp_sekaligus_menyimpan_matriks_temuan(): void
    {
        $matriks = [
            ['lhp' => '1', 'judul_temuan' => 'Pajak MBLB', 'nilai_temuan' => '157.656.000', 'paket_pekerjaan' => 'Peningkatan Jalan Long Melaham', 'rekomendasi' => [
                ['uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '148.705.200,96', 'tindak_lanjut' => 'STS', 'status' => 'belum_sesuai',
                    'nilai_sesuai' => '5.492.550', 'nilai_belum_sesuai' => '143.212.650,96', 'nilai_belum_ditindaklanjuti' => '0', 'nilai_tddas' => '',
                    'kesimpulan' => 'Belum ada STS', 'nilai_penyetoran' => '5.492.550'],
            ]],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertRedirect(route('lhp-bpk-ri.index'));

        $lhp = LhpBpkRiLhp::where('nomor_lhp', '8.B/LHP/XIX.SMD/V/2015')->firstOrFail();
        $temuan = $lhp->subObjeks()->firstOrFail()->temuans()->firstOrFail();
        $this->assertSame('Pajak MBLB', $temuan->judul_temuan);
        $this->assertSame('157656000.00', $temuan->nilai_temuan);
        $this->assertSame('Peningkatan Jalan Long Melaham', $temuan->paket_pekerjaan);

        $rekomendasi = $temuan->rekomendasis()->firstOrFail();
        $this->assertSame('148705200.96', $rekomendasi->nilai_rekomendasi);
        $this->assertSame('143212650.96', $rekomendasi->nilai_belum_sesuai);
        $this->assertSame('0.00', $rekomendasi->nilai_tddas);
        $this->assertSame('belum_sesuai', $rekomendasi->status);
        $this->assertSame('Belum ada STS', $rekomendasi->kesimpulan);
        $this->assertSame(0, LhpBpkRiLhp::where('nomor_lhp', '8.A/LHP/XIX.SMD/V/2015')->firstOrFail()->subObjeks()->count());

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.rekomendasi.index', $temuan->id))
            ->assertOk()
            ->assertSee('value="148.705.200,96"', false)
            ->assertSee('Belum ada STS');
    }

    public function test_matriks_temuan_wajib_lengkap_dan_lhp_valid(): void
    {
        $matriks = [['lhp' => '9', 'judul_temuan' => '', 'nilai_temuan' => '0', 'rekomendasi' => [['uraian_rekomendasi' => '', 'nilai_rekomendasi' => '0', 'status' => 'x']]]];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasErrors(['temuan.0.lhp', 'temuan.0.judul_temuan', 'temuan.0.rekomendasi.0.uraian_rekomendasi', 'temuan.0.rekomendasi.0.status']);

        $this->assertDatabaseCount('lhp_bpk_ris', 0);
    }

    public function test_form_tambah_dan_edit_sama_sama_menampilkan_matriks(): void
    {
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.create'))
            ->assertOk()
            ->assertSee('MATRIKS PEMANTAUAN TINDAK LANJUT')
            ->assertSee('data-matriks-form', false)
            ->assertSeeInOrder(['Uraian</th>', 'NAMA PAKET PEKERJAAN', 'Jml</th>'])
            ->assertSee('NAMA PAKET PEKERJAAN')
            ->assertSee('name="temuan[__T__][rekomendasi][__R__][paket][0][nama_penyedia]"', false);

        $st = $this->buatSt();
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))
            ->assertOk()
            ->assertSee('MATRIKS PEMANTAUAN TINDAK LANJUT')
            ->assertSee('data-matriks-form', false)
            ->assertSee('name="temuan[__T__][rekomendasi][__R__][paket][0][nama_penyedia]"', false)
            ->assertDontSee('name="nomor_st"', false);
    }

    public function test_tambah_tanpa_isian_surat_tugas_mengambil_data_dari_lhp(): void
    {
        $payload = collect($this->payload())->except(['nomor_st', 'tanggal_st', 'tanggal_mulai_st', 'tanggal_berakhir_st', 'perihal_surat_tugas', 'objek_pemeriksaan', 'ketua_tim', 'anggota'])->all();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lhp-bpk-ri.index'));

        $st = LhpBpkRi::firstOrFail();
        $this->assertSame('8.A/LHP/XIX.SMD/V/2015', $st->nomor_st);
        $this->assertSame('2023-11-12', $st->tanggal_st->format('Y-m-d'));
        $this->assertSame('2023-11-12', $st->tanggal_berakhir_st->format('Y-m-d'));
        $this->assertSame('Laporan Keuangan', $st->perihal_surat_tugas);

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.create'))->assertDontSee('name="nomor_st"', false);
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))->assertDontSee('name="nomor_st"', false);
    }

    public function test_edit_tanpa_isian_surat_tugas_mempertahankan_data_st_dan_opd_lhp(): void
    {
        $st = $this->buatSt();
        $lhp = $st->lhps()->orderBy('id')->get();
        $payload = collect($this->payload())->only('lhp')->all();
        foreach ($payload['lhp'] as $kunci => $baris) {
            $payload['lhp'][$kunci] = ['id' => $lhp[$kunci]->id, ...collect($baris)->except('opd_id')->all()];
        }
        $payload['lhp'][0]['judul_laporan'] = 'Judul Baru';

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.update', $st->id), $payload)
            ->assertSessionHasNoErrors();

        $st->refresh();
        $this->assertSame('800/001/BPK RI-LKPD/IV/2015', $st->nomor_st);
        $this->assertSame(['Ani', 'Citra'], $st->anggotas()->orderBy('id')->pluck('nama')->all());
        $this->assertSame('Judul Baru', $lhp[0]->refresh()->judul_laporan);
        $this->assertSame($lhp[1]->opd_id, $lhp[1]->refresh()->opd_id);
        $this->assertNotNull($lhp[1]->opd_id);
    }

    public function test_jml_matriks_diisi_manual_dan_menentukan_status(): void
    {
        $matriks = [
            ['lhp' => '0', 'judul_temuan' => 'Temuan A', 'jumlah_temuan' => '3', 'nilai_temuan' => '0', 'rekomendasi' => [
                ['uraian_rekomendasi' => 'Rek 1', 'jumlah_rekomendasi' => '2', 'nilai_rekomendasi' => '0', 'jml_sesuai' => '0', 'jml_belum_sesuai' => '0', 'jml_belum_ditindaklanjuti' => '0', 'jml_tddas' => '1'],
                ['uraian_rekomendasi' => 'Rek 2', 'nilai_rekomendasi' => '0'],
            ]],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasNoErrors();

        $temuan = LhpBpkRiLhp::where('nomor_lhp', '8.A/LHP/XIX.SMD/V/2015')->firstOrFail()->subObjeks()->firstOrFail()->temuans()->firstOrFail();
        $this->assertSame(3, $temuan->jumlah_temuan);

        [$pertama, $kedua] = $temuan->rekomendasis()->orderBy('id')->get();
        $this->assertSame(2, $pertama->jumlah_rekomendasi);
        $this->assertSame(1, $pertama->jml_tddas);
        $this->assertSame('tddas', $pertama->status);
        $this->assertSame(1, $kedua->jumlah_rekomendasi);
        $this->assertSame('belum_ditindaklanjuti', $kedua->status);
    }

    public function test_rekomendasi_matriks_menyimpan_opd_penanggung_jawab(): void
    {
        $opd = Opd::orderByDesc('id')->firstOrFail();
        $matriks = [['lhp' => '0', 'judul_temuan' => 'Temuan A', 'nilai_temuan' => '0', 'rekomendasi' => [
            ['uraian_rekomendasi' => 'Rek dengan OPD', 'nilai_rekomendasi' => '0', 'opd_id' => (string) $opd->id],
            ['uraian_rekomendasi' => 'Rek tanpa OPD', 'nilai_rekomendasi' => '0', 'opd_id' => ''],
        ]]];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasNoErrors();

        $rekomendasi = LhpBpkRiTemuanRekomendasi::orderBy('id')->get();
        $this->assertSame($opd->id, $rekomendasi[0]->opd_id);
        $this->assertNull($rekomendasi[1]->opd_id);

        $matriks[0]['rekomendasi'][0]['opd_id'] = '999999';
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.opd_id');
    }

    public function test_tambah_tanpa_opd_lhp_mengambil_opd_dari_rekomendasi_matriks(): void
    {
        $opd = Opd::orderByDesc('id')->firstOrFail();
        $payload = $this->payload();
        unset($payload['lhp'][0]['opd_id'], $payload['lhp'][1]['opd_id']);
        $matriks = [['lhp' => '0', 'judul_temuan' => 'Temuan A', 'nilai_temuan' => '0', 'rekomendasi' => [
            ['uraian_rekomendasi' => 'Rek tanpa OPD', 'nilai_rekomendasi' => '0'],
            ['uraian_rekomendasi' => 'Rek dengan OPD', 'nilai_rekomendasi' => '0', 'opd_id' => (string) $opd->id],
        ]]];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), [...$payload, 'matriks' => json_encode($matriks)])
            ->assertSessionHasNoErrors();

        $this->assertSame($opd->id, LhpBpkRiLhp::where('nomor_lhp', '8.A/LHP/XIX.SMD/V/2015')->value('opd_id'));
        $this->assertNull(LhpBpkRiLhp::where('nomor_lhp', '8.B/LHP/XIX.SMD/V/2015')->value('opd_id'));

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.create'))->assertDontSee('[opd_id]" required', false);
        $st = LhpBpkRi::firstOrFail();
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))->assertDontSee('[opd_id]" required', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadMatriksDenganBerkas(): array
    {
        $matriks = [
            '5' => ['lhp' => '1', 'judul_temuan' => 'Pajak MBLB', 'nilai_temuan' => '1.000', 'paket_pekerjaan' => 'Paket Jalan', 'rekomendasi' => [
                '2' => ['uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '1.000'],
            ]],
        ];

        return $this->payload([
            'matriks' => json_encode($matriks),
            'berkas_matriks' => ['5' => ['2' => [
                0 => ['berkas' => [UploadedFile::fake()->create('sts.pdf', 50, 'application/pdf'), UploadedFile::fake()->image('foto.jpg')], 'keterangan' => 'Bukti setor STS'],
                3 => ['berkas' => [UploadedFile::fake()->create('surat.docx', 20)], 'keterangan' => ''],
            ]]],
        ]);
    }

    public function test_kolom_19_matriks_menyimpan_banyak_berkas_dengan_keterangan(): void
    {
        Storage::fake('local');

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lhp-bpk-ri.index'));

        $rekomendasi = LhpBpkRiTemuanRekomendasi::where('uraian_rekomendasi', 'Setor kekurangan')->firstOrFail();
        $berkas = $rekomendasi->berkasTindakLanjut()->get();
        $this->assertSame(['sts.pdf', 'foto.jpg', 'surat.docx'], $berkas->pluck('file_name')->all());
        $this->assertSame(['Bukti setor STS', 'Bukti setor STS', null], $berkas->pluck('keterangan')->all());
        $berkas->each(fn (Document $dokumen) => Storage::disk('local')->assertExists($dokumen->file_path));

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.rekomendasi.index', $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id))
            ->assertOk()
            ->assertSee('sts.pdf')
            ->assertSee('Bukti setor STS')
            ->assertSee(route('lhp-bpk-ri.berkas.unduh', $berkas[0]->id));

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.berkas.unduh', $berkas[0]->id))
            ->assertOk()
            ->assertDownload('sts.pdf');
    }

    public function test_pratinjau_berkas_pdf_bpk_ditampilkan_inline_dan_memerlukan_login(): void
    {
        Storage::fake('local');
        $lhp = $this->buatSt()->lhps()->firstOrFail();
        $subObjek = $lhp->subObjeks()->create(['nama_sub_objek' => 'Subjek']);
        $temuan = $subObjek->temuans()->create([
            'judul_temuan' => 'Temuan',
            'nilai_temuan' => 100,
            'paket_pekerjaan' => 'Paket',
        ]);
        $rekomendasi = $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'Rekomendasi',
            'nilai_rekomendasi' => 100,
            'status' => 'belum_sesuai',
        ]);
        $path = 'bpk-tindak-lanjut/pratinjau.pdf';
        Storage::disk('local')->put($path, '%PDF-1.7 preview');
        $berkas = $rekomendasi->documents()->create([
            'document_type' => Document::JENIS_TL_BPK,
            'file_name' => 'pratinjau.pdf',
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => 16,
            'disk' => 'local',
        ]);

        auth()->logout();

        $this->get(route('lhp-bpk-ri.berkas.pratinjau', $berkas->id))
            ->assertRedirect(route('login'));

        $respons = $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.berkas.pratinjau', $berkas->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertStreamedContent('%PDF-1.7 preview');

        $this->assertStringStartsWith('inline;', $respons->headers->get('Content-Disposition'));
    }

    public function test_pratinjau_berkas_yang_tidak_didukung_tetap_diunduh(): void
    {
        Storage::fake('local');
        $lhp = $this->buatSt()->lhps()->firstOrFail();
        $subObjek = $lhp->subObjeks()->create(['nama_sub_objek' => 'Subjek']);
        $temuan = $subObjek->temuans()->create([
            'judul_temuan' => 'Temuan',
            'nilai_temuan' => 100,
            'paket_pekerjaan' => 'Paket',
        ]);
        $rekomendasi = $temuan->rekomendasis()->create([
            'uraian_rekomendasi' => 'Rekomendasi',
            'nilai_rekomendasi' => 100,
            'status' => 'belum_sesuai',
        ]);
        $path = 'bpk-tindak-lanjut/bukti.docx';
        Storage::disk('local')->put($path, 'document');
        $berkas = $rekomendasi->documents()->create([
            'document_type' => Document::JENIS_TL_BPK,
            'file_name' => 'bukti.docx',
            'file_path' => $path,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 8,
            'disk' => 'local',
        ]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-bpk-ri.berkas.pratinjau', $berkas->id))
            ->assertDownload('bukti.docx');
    }

    public function test_kolom_19_menolak_jenis_berkas_yang_tidak_diizinkan(): void
    {
        $payload = $this->payloadMatriksDenganBerkas();
        $payload['berkas_matriks']['5']['2'][0]['berkas'] = [UploadedFile::fake()->create('virus.exe', 10)];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $payload)
            ->assertSessionHasErrors('berkas_matriks.5.2.0.berkas.0');

        $this->assertSame(0, LhpBpkRiTemuanRekomendasi::count());
    }

    public function test_berkas_rekomendasi_bisa_ditambah_dihapus_dan_ikut_terhapus_bersama_lhp(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $hapus = $rekomendasi->berkasTindakLanjut()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.rekomendasi.update', [$rekomendasi->lhp_bpk_ri_sub_objek_temuan_id, $rekomendasi->id]), [
                'uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '1.000', 'status' => 'sesuai',
                'berkas' => [['berkas' => [UploadedFile::fake()->create('bukti-baru.pdf', 10, 'application/pdf')], 'keterangan' => 'Bukti tambahan']],
                'hapus_berkas' => [$hapus->id],
            ])
            ->assertSessionHasNoErrors();

        $nama = $rekomendasi->berkasTindakLanjut()->pluck('keterangan', 'file_name')->all();
        $this->assertSame(['foto.jpg' => 'Bukti setor STS', 'surat.docx' => null, 'bukti-baru.pdf' => 'Bukti tambahan'], $nama);
        Storage::disk('local')->assertMissing($hapus->file_path);

        $jalur = $rekomendasi->berkasTindakLanjut()->pluck('file_path');
        $this->actingAs($this->pengelola)->delete(route('lhp-bpk-ri.destroy', $rekomendasi->temuan->subObjek->lhp->lhp_bpk_ri_id));

        $this->assertSame(0, Document::where('document_type', Document::JENIS_TL_BPK)->count());
        $jalur->each(fn (string $path) => Storage::disk('local')->assertMissing($path));
    }

    public function test_form_edit_menampilkan_matriks_tersimpan(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::firstOrFail();
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $rekomendasi->update(['nilai_sesuai' => 148705200.96, 'kesimpulan' => 'Sudah setor']);

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))
            ->assertOk()
            ->assertSee('Pajak MBLB')
            ->assertSee('Setor kekurangan')
            ->assertSee('value="148.705.200,96"', false)
            ->assertSee('Sudah setor')
            ->assertSee('name="temuan[0][id]" value="'.$rekomendasi->lhp_bpk_ri_sub_objek_temuan_id.'"', false)
            ->assertSee('name="temuan[0][rekomendasi][0][id]" value="'.$rekomendasi->id.'"', false)
            ->assertSee('name="temuan[0][rekomendasi][0][paket][0][nama_paket]"', false)
            ->assertSee('Paket Jalan</textarea>', false)
            ->assertSee('sts.pdf')
            ->assertSee('name="hapus_berkas_matriks[]"', false);
    }

    public function test_edit_matriks_mengubah_menambah_dan_menghapus_temuan_rekomendasi_serta_berkas(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::with('lhps')->firstOrFail();
        $rekLama = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $temuanId = $rekLama->lhp_bpk_ri_sub_objek_temuan_id;
        $rekDibuang = $rekLama->temuan->rekomendasis()->create(['uraian_rekomendasi' => 'Dibuang', 'nilai_rekomendasi' => 0, 'status' => 'sesuai']);
        $temuanDibuang = $rekLama->temuan->subObjek->temuans()->create(['judul_temuan' => 'Temuan dibuang', 'nilai_temuan' => 0, 'paket_pekerjaan' => '-']);
        $berkasDihapus = $rekLama->berkasTindakLanjut()->firstOrFail();

        $matriks = [
            '0' => ['id' => (string) $temuanId, 'lhp' => '0', 'judul_temuan' => 'Pajak MBLB (revisi)', 'nilai_temuan' => '2.000', 'paket_pekerjaan' => 'Paket Jalan Revisi', 'rekomendasi' => [
                '0' => ['id' => (string) $rekLama->id, 'uraian_rekomendasi' => 'Setor kekurangan', 'nilai_rekomendasi' => '1.000', 'jml_sesuai' => '1', 'nilai_sesuai' => '1.000'],
                '1' => ['uraian_rekomendasi' => 'Rekomendasi baru', 'nilai_rekomendasi' => '500'],
            ]],
            '1' => ['lhp' => '1', 'judul_temuan' => 'Temuan baru di LHP kedua', 'nilai_temuan' => '0', 'paket_pekerjaan' => 'Paket Irigasi', 'rekomendasi' => [
                '0' => ['uraian_rekomendasi' => 'Rek temuan baru', 'nilai_rekomendasi' => '0'],
            ]],
        ];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.update', $st->id), [
                'lhp' => $st->lhps->map(fn ($lhp) => ['id' => $lhp->id, ...$lhp->only(['nomor_lhp', 'judul_laporan', 'tahun_pemeriksaan']), 'tanggal_lhp' => $lhp->tanggal_lhp->format('Y-m-d')])->all(),
                'matriks' => json_encode($matriks),
                'hapus_berkas_matriks' => [$berkasDihapus->id],
                'berkas_matriks' => ['0' => ['1' => [['berkas' => [UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf')], 'keterangan' => 'Berkas rek baru']]]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lhp-bpk-ri.index'));

        $rekLama->refresh();
        $this->assertSame('Pajak MBLB (revisi)', $rekLama->temuan->judul_temuan);
        $this->assertSame('Paket Jalan Revisi', $rekLama->temuan->paket_pekerjaan);
        $this->assertSame('sesuai', $rekLama->status);
        $this->assertSame(['Setor kekurangan', 'Rekomendasi baru'], $rekLama->temuan->rekomendasis()->orderBy('id')->pluck('uraian_rekomendasi')->all());
        $this->assertDatabaseMissing('lhp_bpk_ri_temuan_rekomendasis', ['id' => $rekDibuang->id]);
        $this->assertDatabaseMissing('lhp_bpk_ri_sub_objek_temuans', ['id' => $temuanDibuang->id]);
        $this->assertSame(1, $st->lhps[1]->subObjeks()->firstOrFail()->temuans()->where('judul_temuan', 'Temuan baru di LHP kedua')->count());
        $this->assertSame('Paket Irigasi', $st->lhps[1]->subObjeks()->firstOrFail()->temuans()->where('judul_temuan', 'Temuan baru di LHP kedua')->value('paket_pekerjaan'));

        $this->assertSame(['foto.jpg', 'surat.docx'], $rekLama->berkasTindakLanjut()->pluck('file_name')->all());
        Storage::disk('local')->assertMissing($berkasDihapus->file_path);
        $this->assertSame('Berkas rek baru', LhpBpkRiTemuanRekomendasi::where('uraian_rekomendasi', 'Rekomendasi baru')->firstOrFail()->berkasTindakLanjut()->value('keterangan'));
    }

    public function test_satu_rekomendasi_menyimpan_banyak_paket_dengan_penyedia_dan_nilai(): void
    {
        $paket = collect(range(1, 10))->mapWithKeys(fn (int $i): array => [$i => ['nama_paket' => "Paket {$i}", 'nama_penyedia' => "CV Penyedia {$i}", 'nilai' => '1.000.000,25']])->all();
        $isian = fn (array $rekomendasi, array $temuan = []): string => json_encode([[
            'lhp' => '0', 'judul_temuan' => 'Kekurangan volume', 'nilai_temuan' => '0', ...$temuan,
            'rekomendasi' => [['uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '5', 'paket_dikirim' => '1', ...$rekomendasi]],
        ]]);

        // Baris paket kosong diabaikan; Nilai Rekomendasi mengikuti jumlah nilai paket sampai sen.
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => $isian(['paket' => [...$paket, ['nama_paket' => '', 'nama_penyedia' => '', 'nilai' => '0,00']]])]))
            ->assertSessionHasNoErrors();

        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $this->assertSame(array_column($paket, 'nama_penyedia'), $rekomendasi->pakets()->pluck('nama_penyedia')->all());
        $this->assertSame('10000002.50', $rekomendasi->nilai_rekomendasi);
        $this->assertStringStartsWith('Paket 1; Paket 2;', $rekomendasi->temuan->paket_pekerjaan);

        $st = LhpBpkRi::with('lhps')->firstOrFail();
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))
            ->assertOk()
            ->assertSee('name="temuan[0][rekomendasi][0][paket][9][nama_paket]"', false)
            ->assertSee('CV Penyedia 10</textarea>', false)
            ->assertSee('value="1.000.000,25"', false);

        // Halaman Rekomendasi tidak bisa membuat Nilai Rekomendasi berbeda dari jumlah paket.
        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.rekomendasi.update', [$rekomendasi->lhp_bpk_ri_sub_objek_temuan_id, $rekomendasi->id]), ['uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '7', 'status' => 'sesuai'])
            ->assertSessionHasNoErrors();
        $this->assertSame('10000002.50', $rekomendasi->refresh()->nilai_rekomendasi);
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.rekomendasi.index', $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id))
            ->assertSee('CV Penyedia 10')
            ->assertSee('Dihitung dari jumlah nilai paket');

        $simpan = fn (array $isiRekomendasi) => $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.update', $st->id), [
            'lhp' => $st->lhps->map(fn ($lhp) => ['id' => $lhp->id, ...$lhp->only(['nomor_lhp', 'tahun_pemeriksaan']), 'tanggal_lhp' => $lhp->tanggal_lhp->format('Y-m-d')])->all(),
            'matriks' => $isian(['id' => (string) $rekomendasi->id, ...$isiRekomendasi], ['id' => (string) $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id]),
        ]);

        // Paket dikurangi menjadi satu, lalu semuanya dihapus: Nilai Rekomendasi kembali manual.
        $simpan(['paket' => [3 => ['nama_paket' => 'Paket 4', 'nama_penyedia' => 'CV X', 'nilai' => '500']]])->assertSessionHasNoErrors();
        $this->assertSame(['Paket 4'], $rekomendasi->pakets()->pluck('nama_paket')->all());
        $this->assertSame('500.00', $rekomendasi->refresh()->nilai_rekomendasi);
        $simpan([])->assertSessionHasNoErrors();
        $this->assertSame(0, $rekomendasi->pakets()->count());
        $this->assertSame('5.00', $rekomendasi->refresh()->nilai_rekomendasi);
        $this->assertSame('-', $rekomendasi->temuan()->value('paket_pekerjaan'));
    }

    public function test_satu_rekomendasi_menyimpan_banyak_tindak_lanjut_bertanggal(): void
    {
        $matriks = fn (array $rekomendasi, array $temuan = []): string => json_encode([[
            'lhp' => '0', 'judul_temuan' => 'A', 'nilai_temuan' => '0', ...$temuan,
            'rekomendasi' => [['uraian_rekomendasi' => 'B', 'nilai_rekomendasi' => '0', 'jml_belum_sesuai' => '1', ...$rekomendasi]],
        ]]);
        // Teks lama tanpa riwayat tetap tersimpan dan tampil sebagai baris pertama tanpa tanggal.
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => $matriks(['tindak_lanjut' => 'Telah ada setoran 20 juta'])]))
            ->assertSessionHasNoErrors();
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $this->assertSame([['tanggal' => null, 'uraian' => 'Telah ada setoran 20 juta']], $rekomendasi->isianTindakLanjut());

        $st = LhpBpkRi::with('lhps')->firstOrFail();
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))
            ->assertOk()
            ->assertSee('Telah ada setoran 20 juta</textarea>', false)
            ->assertSee('name="temuan[0][rekomendasi][0][riwayat_tl][0][tanggal]" type="date" value=""', false);

        $simpan = fn (array $isi) => $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.update', $st->id), [
            'lhp' => $st->lhps->map(fn ($lhp) => ['id' => $lhp->id, ...$lhp->only(['nomor_lhp', 'tahun_pemeriksaan']), 'tanggal_lhp' => $lhp->tanggal_lhp->format('Y-m-d')])->all(),
            'matriks' => $matriks(['id' => (string) $rekomendasi->id, 'riwayat_tl_dikirim' => '1', ...$isi], ['id' => (string) $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id]),
        ]);
        $simpan(['riwayat_tl' => [
            0 => ['tanggal' => '', 'uraian' => 'Telah ada setoran 20 juta'],
            4 => ['tanggal' => '2026-12-29', 'uraian' => 'Setoran kedua'],
            5 => ['tanggal' => '2026-12-29', 'uraian' => ''],
        ]])->assertSessionHasNoErrors();
        $this->assertSame("Telah ada setoran 20 juta\n29-12-2026: Setoran kedua", $rekomendasi->refresh()->tindak_lanjut);
        $this->assertSame(2, $rekomendasi->tindakLanjuts()->count());

        // Halaman Rekomendasi memakai riwayat yang sama; teks lama tidak menimpanya.
        $urlRekomendasi = [$rekomendasi->lhp_bpk_ri_sub_objek_temuan_id, $rekomendasi->id];
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.rekomendasi.index', $urlRekomendasi[0]))
            ->assertSee('name="riwayat_tl[1][tanggal]" type="date" value="2026-12-29"', false);
        $isian = ['uraian_rekomendasi' => 'B', 'nilai_rekomendasi' => '0', 'status' => 'belum_sesuai'];
        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.rekomendasi.update', $urlRekomendasi), [...$isian, 'tindak_lanjut' => 'Tertimpa'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Setoran kedua', $rekomendasi->refresh()->tindak_lanjut);
        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.rekomendasi.update', $urlRekomendasi), [...$isian, 'riwayat_tl' => [['tanggal' => 'bukan tanggal', 'uraian' => 'X']]])
            ->assertSessionHasErrors('riwayat_tl.0.tanggal');
        $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.rekomendasi.update', $urlRekomendasi), [...$isian, 'riwayat_tl_dikirim' => '1', 'riwayat_tl' => [['tanggal' => '2026-12-30', 'uraian' => 'Lunas']]])
            ->assertSessionHasNoErrors();
        $this->assertSame('30-12-2026: Lunas', $rekomendasi->refresh()->tindak_lanjut);

        // Semua baris dihapus di Matriks.
        $simpan([])->assertSessionHasNoErrors();
        $this->assertNull($rekomendasi->refresh()->tindak_lanjut);
        $this->assertSame(0, $rekomendasi->tindakLanjuts()->count());
    }

    public function test_setoran_dan_bukti_disimpan_per_paket_dan_tidak_berpindah_paket(): void
    {
        Storage::fake('local');
        $isian = fn (array $paket, array $rekomendasi = [], array $temuan = []): string => json_encode([[
            'lhp' => '0', 'judul_temuan' => 'Kekurangan volume', 'nilai_temuan' => '0', ...$temuan,
            'rekomendasi' => [['uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '0', 'nilai_sesuai' => '9', 'paket_dikirim' => '1', 'paket' => $paket, ...$rekomendasi]],
        ]]);
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payload([
            'matriks' => $isian([
                0 => ['nama_paket' => 'Paket A', 'nilai' => '1.000'],
                4 => ['nama_paket' => 'Paket B', 'nilai' => '2.000', 'sesuai' => '1.500,50', 'setor' => '1.200', 'tgl_setor' => '2026-05-18'],
            ]),
            'berkas_paket' => ['0' => ['0' => [4 => ['berkas' => [UploadedFile::fake()->create('sts-b.pdf', 10, 'application/pdf')], 'keterangan' => 'STS B']]]],
        ]))->assertSessionHasNoErrors();

        // Nilai rekomendasi, sesuai, penyetoran, dan tanggal mengikuti rincian paket.
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $this->assertSame(['3000.00', '1500.50', '1200.00', '2026-05-18'], [$rekomendasi->nilai_rekomendasi, $rekomendasi->nilai_sesuai, $rekomendasi->nilai_penyetoran, $rekomendasi->tanggal_setor->toDateString()]);
        [$paketA, $paketB] = $rekomendasi->pakets()->get()->all();
        $berkas = $rekomendasi->berkasTindakLanjut()->firstOrFail();
        $this->assertSame([$paketB->id, 'STS B'], [(int) $berkas->lhp_bpk_ri_rekomendasi_paket_id, $berkas->keterangan]);

        $st = LhpBpkRi::with('lhps')->firstOrFail();
        $simpan = fn (array $paket, array $lain = []) => $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.update', $st->id), [
            'lhp' => $st->lhps->map(fn ($lhp) => ['id' => $lhp->id, ...$lhp->only(['nomor_lhp', 'tahun_pemeriksaan']), 'tanggal_lhp' => $lhp->tanggal_lhp->format('Y-m-d')])->all(),
            'matriks' => $isian($paket, ['id' => (string) $rekomendasi->id], ['id' => (string) $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id]),
            ...$lain,
        ]);
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st->id))->assertOk()
            ->assertSee('name="temuan[0][rekomendasi][0][paket][1][id]" value="'.$paketB->id.'"', false)
            ->assertSee('name="berkas_paket[0][0][1-0][berkas][]"', false)
            ->assertSee('name="paket_berkas['.$berkas->id.']"', false);

        // Halaman Rekomendasi tidak menimpa setoran yang dirinci per paket.
        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.rekomendasi.update', [$rekomendasi->lhp_bpk_ri_sub_objek_temuan_id, $rekomendasi->id]), [
            'uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '7', 'nilai_sesuai' => '7', 'nilai_penyetoran' => '7', 'status' => 'belum_sesuai',
        ])->assertSessionHasNoErrors();
        $this->assertSame(['1500.50', '1200.00'], [$rekomendasi->refresh()->nilai_sesuai, $rekomendasi->nilai_penyetoran]);

        // Paket A (urutan pertama) dihapus: setoran & bukti tetap milik paket B.
        $isiB = ['id' => (string) $paketB->id, 'nama_paket' => 'Paket B', 'nilai' => '2.000', 'sesuai' => '1.500,50', 'setor' => '1.200', 'tgl_setor' => '2026-05-18'];
        $simpan([1 => $isiB], ['paket_berkas' => [$berkas->id => (string) $paketB->id]])->assertRedirect(route('lhp-bpk-ri.index'))->assertSessionHasNoErrors();
        $this->assertSame([$paketB->id], $rekomendasi->pakets()->pluck('id')->all());
        $this->assertSame($paketB->id, (int) $berkas->refresh()->lhp_bpk_ri_rekomendasi_paket_id);

        // Paket di luar rekomendasi ini tidak bisa dipilih, tanggal salah ditolak, dan paket yang dihapus tidak menghapus buktinya.
        $simpan([1 => $isiB], ['paket_berkas' => [$berkas->id => (string) $paketA->id]])->assertSessionHasNoErrors();
        $this->assertNull($berkas->refresh()->lhp_bpk_ri_rekomendasi_paket_id);
        $simpan([1 => [...$isiB, 'tgl_setor' => '0001-05-18']])->assertSessionHasErrors('temuan.0.rekomendasi.0.paket.1.tgl_setor');
        $simpan([1 => $isiB], ['paket_berkas' => [$berkas->id => (string) $paketB->id]])->assertSessionHasNoErrors();
        $simpan([])->assertRedirect(route('lhp-bpk-ri.index'));
        $this->assertNull($berkas->refresh()->lhp_bpk_ri_rekomendasi_paket_id);
    }

    public function test_paket_bernilai_wajib_punya_nama_dan_perubahannya_terdeteksi(): void
    {
        $matriks = [['lhp' => '0', 'judul_temuan' => 'A', 'nilai_temuan' => '0', 'rekomendasi' => [['uraian_rekomendasi' => 'B', 'nilai_rekomendasi' => '0',
            'paket' => [['nama_paket' => '', 'nama_penyedia' => 'CV X', 'nilai' => '1.000']]]]]];
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.paket.0.nama_paket');

        $matriks[0]['rekomendasi'][0]['paket'][0]['nama_paket'] = 'Paket';
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))->assertSessionHasNoErrors();

        $st = LhpBpkRi::firstOrFail();
        $versi = VersiData::bpk($st);
        LhpBpkRiTemuanRekomendasi::firstOrFail()->pakets()->firstOrFail()->update(['nama_penyedia' => 'CV Y']);
        $this->assertNotSame($versi, VersiData::bpk($st));
    }

    public function test_edit_tanpa_kiriman_matriks_tidak_menghapus_temuan(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payloadMatriksDenganBerkas());
        $st = LhpBpkRi::with('lhps')->firstOrFail();

        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.update', $st->id), [
            'lhp' => $st->lhps->map(fn ($lhp) => ['id' => $lhp->id, ...$lhp->only(['nomor_lhp', 'tahun_pemeriksaan']), 'tanggal_lhp' => $lhp->tanggal_lhp->format('Y-m-d')])->all(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, LhpBpkRiTemuanRekomendasi::count());
    }

    public function test_berkas_kolom_19_dibatasi_20_mb_per_file(): void
    {
        Storage::fake('local');
        $this->assertSame(20480, LhpBpkRiTemuanRekomendasi::batasBerkasKb());

        $payload = $this->payloadMatriksDenganBerkas();
        $payload['berkas_matriks']['5']['2'] = [['berkas' => [UploadedFile::fake()->create('terlalu-besar.pdf', 20481, 'application/pdf')], 'keterangan' => 'Besar']];
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $payload)
            ->assertSessionHasErrors('berkas_matriks.5.2.0.berkas.0');

        $payload['berkas_matriks']['5']['2'] = [['berkas' => [UploadedFile::fake()->create('pas-20mb.pdf', 20480, 'application/pdf')], 'keterangan' => 'Pas 20 MB']];
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame('pas-20mb.pdf', LhpBpkRiTemuanRekomendasi::firstOrFail()->berkasTindakLanjut()->value('file_name'));

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.create'))
            ->assertSee('maks 20 MB/file')
            ->assertSee('data-maks-kb="20480"', false);
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.rekomendasi.index', LhpBpkRiTemuanRekomendasi::firstOrFail()->lhp_bpk_ri_sub_objek_temuan_id))
            ->assertSee('maks 20 MB per file');
    }

    public function test_matriks_menyimpan_tanggal_setor(): void
    {
        $matriks = [
            '1' => ['lhp' => '1', 'judul_temuan' => 'Kelebihan bayar', 'nilai_temuan' => '1.000', 'rekomendasi' => [
                '1' => ['uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '1.000', 'nilai_penyetoran' => '1.000', 'tanggal_setor' => '2026-08-17'],
                '2' => ['uraian_rekomendasi' => 'Tanpa setor', 'nilai_rekomendasi' => '0', 'tanggal_setor' => ''],
            ]],
        ];
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasNoErrors();

        $rekomendasi = LhpBpkRiTemuanRekomendasi::orderBy('id')->get();
        $this->assertSame('2026-08-17', $rekomendasi[0]->tanggal_setor->toDateString());
        $this->assertNull($rekomendasi[1]->tanggal_setor);

        $matriks['1']['rekomendasi']['1']['tanggal_setor'] = 'bukan-tanggal';
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasErrors('temuan.1.rekomendasi.1.tanggal_setor');
    }

    public function test_tgl_setor_hanya_diisi_per_paket_dan_tanggal_lama_tidak_hilang(): void
    {
        $matriks = ['1' => ['lhp' => '1', 'judul_temuan' => 'Kelebihan bayar', 'nilai_temuan' => '1.000', 'rekomendasi' => [
            '1' => ['uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '1.000', 'paket_dikirim' => '1', 'paket' => [
                ['nama_paket' => 'Paket A', 'nilai' => '1.000', 'sesuai' => '1.000', 'tgl_setor' => '2026-05-18'],
            ]],
        ]]];
        $this->actingAs($this->pengelola)
            ->post(route('lhp-bpk-ri.store'), $this->payload(['matriks' => json_encode($matriks)]))
            ->assertSessionHasNoErrors();
        $st = LhpBpkRi::firstOrFail();
        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $this->assertSame('2026-05-18', $rekomendasi->tanggal_setor->toDateString());

        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st))
            ->assertSee('[setoran][0][tanggal]', false)
            ->assertDontSee('[tanggal_setor]', false);

        $simpan = function () use ($matriks, $st, $rekomendasi): void {
            $baris = $matriks['1'];
            $baris['id'] = $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id;
            $baris['lhp'] = (string) $st->lhps()->firstOrFail()->id;
            $baris['rekomendasi']['1']['id'] = $rekomendasi->id;
            $baris['rekomendasi']['1']['paket'][0] = ['id' => $rekomendasi->pakets()->firstOrFail()->id, 'tgl_setor' => ''] + $baris['rekomendasi']['1']['paket'][0];
            $this->actingAs($this->pengelola)
                ->put(route('lhp-bpk-ri.update', $st), $this->isianEdit($st->fresh(), ['1' => $baris]))
                ->assertSessionHasNoErrors();
        };

        // Tanggal dari paket ikut kosong saat tanggal paketnya dihapus.
        $simpan();
        $this->assertNull($rekomendasi->fresh()->tanggal_setor);

        // Tanggal yang dulu diisi langsung pada rekomendasi tetap tersimpan.
        $rekomendasi->fresh()->update(['tanggal_setor' => '2026-12-18']);
        $simpan();
        $this->assertSame('2026-12-18', $rekomendasi->fresh()->tanggal_setor->toDateString());
    }

    public function test_setoran_paket_bisa_dicicil_dengan_tanggal_dan_bukti_sendiri(): void
    {
        Storage::fake('local');
        $matriks = fn (array $setoran, array $id = []): string => json_encode([[
            'lhp' => '0', 'judul_temuan' => 'Kekurangan volume', 'nilai_temuan' => '0', ...($id['temuan'] ?? []),
            'rekomendasi' => [['uraian_rekomendasi' => 'Setor', 'nilai_rekomendasi' => '0', 'paket_dikirim' => '1', ...($id['rekomendasi'] ?? []), 'paket' => [
                2 => ['nama_paket' => 'Paket A', 'nilai' => '5.000', 'sesuai' => '3.000,50', 'setoran' => $setoran, ...($id['paket'] ?? [])],
            ]]],
        ]]);
        $cicilan = [
            0 => ['nilai' => '2.000', 'tanggal' => '2026-05-18'],
            3 => ['nilai' => '1.000,50', 'tanggal' => '2026-08-01'],
            4 => ['nilai' => '', 'tanggal' => ''],
        ];
        $bukti = fn (string $nama): array => ['berkas' => [UploadedFile::fake()->create($nama, 10, 'application/pdf')], 'keterangan' => 'Ket '.$nama];
        $this->actingAs($this->pengelola)->post(route('lhp-bpk-ri.store'), $this->payload([
            'matriks' => $matriks($cicilan),
            'berkas_paket' => ['0' => ['0' => ['2-0' => $bukti('sts1.pdf'), '2-3' => $bukti('sts2.pdf')]]],
        ]))->assertSessionHasNoErrors();

        $rekomendasi = LhpBpkRiTemuanRekomendasi::firstOrFail();
        $paket = $rekomendasi->pakets()->firstOrFail();
        $this->assertSame(['3000.50', '2026-08-01'], [$paket->nilai_setor, $paket->tanggal_setor->toDateString()]);
        $this->assertSame(['3000.50', '2026-08-01'], [$rekomendasi->nilai_penyetoran, $rekomendasi->tanggal_setor->toDateString()]);
        $this->assertSame([['nilai' => 2000.0, 'tanggal' => '2026-05-18'], ['nilai' => 1000.5, 'tanggal' => '2026-08-01']], $paket->isianSetoran());
        $this->assertSame(
            [[$paket->id, 'Ket sts1.pdf'], [$paket->id, 'Ket sts2.pdf']],
            $rekomendasi->berkasTindakLanjut->map(fn ($berkas): array => [(int) $berkas->lhp_bpk_ri_rekomendasi_paket_id, $berkas->keterangan])->all(),
        );

        $st = LhpBpkRi::firstOrFail();
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.edit', $st))
            ->assertSee('name="temuan[0][rekomendasi][0][paket][0][setoran][1][nilai]"', false)
            ->assertSee('value="1.000,50"', false)
            ->assertSee('name="__BERKAS__[__P__-0][berkas][]"', false);
        $this->actingAs($this->pengelola)->get(route('lhp-bpk-ri.rekomendasi.index', $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id))
            ->assertSeeInOrder(['18-05-2026: 2.000', '01-08-2026: 1.000,50']);
        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.show', 'daftar-kerugian'))
            ->assertSeeInOrder(['Paket A', '3.000,50', '1.999,50', '18 Mei 2026: Rp 2.000,00', '1 Agustus 2026: Rp 1.000,50', 'Semester I 2026<br>Semester II 2026'], false);
        $this->actingAs($this->pengelola)->get(route('laporan-bpk-ri.download', 'daftar-kerugian'))->assertOk();

        // Cicilan yang diubah tab lain terdeteksi; cicilan tanpa nilai ditolak; cicilan bisa dihapus.
        $versi = VersiData::bpk($st);
        $paket->setorans()->firstOrFail()->update(['nilai' => 1999]);
        $this->assertNotSame($versi, VersiData::bpk($st));
        $id = ['temuan' => ['id' => $rekomendasi->lhp_bpk_ri_sub_objek_temuan_id], 'rekomendasi' => ['id' => $rekomendasi->id], 'paket' => ['id' => $paket->id]];
        $simpan = fn (array $setoran) => $this->actingAs($this->pengelola)
            ->put(route('lhp-bpk-ri.update', $st), [...$this->isianEdit($st, []), 'matriks' => $matriks($setoran, $id)]);
        $simpan([$cicilan[0], ['nilai' => '', 'tanggal' => '2026-09-01']])->assertSessionHasErrors('temuan.0.rekomendasi.0.paket.2.setoran');
        $simpan([$cicilan[0], ['nilai' => '5', 'tanggal' => '0001-09-01']])->assertSessionHasErrors('temuan.0.rekomendasi.0.paket.2.setoran.1.tanggal');
        $simpan([$cicilan[0]])->assertSessionHasNoErrors();
        $this->assertSame(['2000.00', '2026-05-18', 1], [$paket->refresh()->nilai_setor, $paket->tanggal_setor->toDateString(), $paket->setorans()->count()]);
    }
}
