<?php

namespace Tests\Feature;

use App\Models\BidangWilayahKerja;
use App\Models\Document;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratPenanggungJawab;
use App\Models\LhpInspektoratRekomendasi;
use App\Models\LhpInspektoratTemuan;
use App\Models\Opd;
use App\Models\Rekomendasi;
use App\Models\Role;
use App\Models\Temuan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LhpInspektoratTest extends TestCase
{
    use RefreshDatabase;

    private User $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        Temuan::create([
            'kode_kelompok' => '1',
            'deskripsi_kelompok' => 'Temuan Kerugian Negara',
            'kode_sub_kelompok' => '01',
            'deskripsi_sub_kelompok' => 'Belanja fiktif',
            'kode_jenis' => '01',
            'deskripsi_jenis' => 'Kerugian negara/daerah',
        ]);

        $this->pengelola = User::factory()->create([
            'role_id' => Role::where('name', 'Pengelola Data')->value('id'),
            'tahun_aktif' => 2023,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'nomor_lhp' => '123/AUDIT/001/TEST',
            'tanggal_lhp' => '2023-11-25',
            'judul_laporan' => 'Testing Pengajuan',
            'tahun_pemeriksaan' => 2023,
            'pagu_anggaran' => 1000000,
            'tahun_anggaran_diawasi' => 2023,
            'bidang_wilayah_kerja_id' => BidangWilayahKerja::value('id'),
            'jenis_pengawasan_id' => JenisPengawasan::value('id'),
            'jumlah_laporan' => 1,
            'opd_id' => Opd::value('id'),
            'judul_temuan' => 'Perjalanan Dinas Tidak Efektif',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => 600000,
            'uraian_ringkas_penyebab' => 'Ada kecurigaan terkait perjalanan dinas',
            'jumlah_dalam_proses' => 1,
            'jumlah_belum_ditindaklanjuti' => 2,
            'nomor_st' => '090/001/Inspektorat/I/2023',
            'tanggal_st' => '2023-09-17',
            'rekomendasi' => [
                [
                    'uraian_rekomendasi' => 'rekomendasi pertama',
                    'rekomendasi_id' => Rekomendasi::value('id'),
                    'jenis_status_id' => JenisStatus::where('kode_status', 'S')->value('id'),
                    'jenis_kerugian_id' => JenisKerugian::value('id'),
                ],
                [
                    'uraian_rekomendasi' => 'rekomendasi kedua',
                    'rekomendasi_id' => Rekomendasi::value('id'),
                    'jenis_status_id' => JenisStatus::where('kode_status', 'DP')->value('id'),
                    'jenis_kerugian_id' => JenisKerugian::value('id'),
                ],
            ],
            ...$overrides,
        ];
    }

    /**
     * Ubah payload datar (satu temuan) ke bentuk form Tambah LHP: temuan[0][...] beserta rekomendasinya.
     * Kunci "penanggung_jawab" pada payload datar menjadi daftar penanggung jawab rekomendasi pertama.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function bentukTambahLhp(array $payload, array $temuanLain = []): array
    {
        $kolomTemuan = ['judul_temuan', 'temuan_id', 'nilai_temuan', 'uraian_ringkas_penyebab', 'rekomendasi', 'nilai_selesai', 'nilai_dalam_proses', 'nilai_belum_ditindaklanjuti'];
        $temuan = Arr::only($payload, $kolomTemuan);
        if (array_key_exists('penanggung_jawab', $payload)) {
            $temuan['rekomendasi'][0]['penanggung_jawab'] = $payload['penanggung_jawab'];
        }

        return [
            ...Arr::except($payload, [...$kolomTemuan, 'penanggung_jawab']),
            'temuan' => [$temuan, ...$temuanLain],
        ];
    }

    /**
     * Bentuk isian form Edit LHP dari data tersimpan: data LHP + semua temuan & rekomendasi beserta id-nya.
     *
     * @return array<string, mixed>
     */
    private function isianFormEdit(LhpInspektorat $lhp): array
    {
        $lhp->load('temuans.rekomendasis');

        return [
            ...Arr::only($this->payload(), ['nomor_lhp', 'tanggal_lhp', 'judul_laporan', 'tahun_pemeriksaan', 'pagu_anggaran', 'tahun_anggaran_diawasi', 'bidang_wilayah_kerja_id', 'jenis_pengawasan_id', 'jumlah_laporan', 'opd_id', 'nomor_st', 'tanggal_st']),
            '_kelola_temuan' => '1',
            'temuan' => $lhp->temuans->map(fn ($temuan) => [
                'id' => $temuan->id,
                ...$temuan->only(['judul_temuan', 'temuan_id', 'uraian_ringkas_penyebab']),
                'nilai_temuan' => number_format((float) $temuan->nilai_temuan, 0, ',', '.'),
                'rekomendasi' => $temuan->rekomendasis->map(fn ($baris) => $baris->only(['id', 'uraian_rekomendasi', 'jenis_rekomendasi', 'dokumen_bahan_tl', 'rekomendasi_id', 'jenis_status_id', 'jenis_kerugian_id']))->all(),
            ])->all(),
        ];
    }

    /**
     * Penanggung jawab tersimpan milik rekomendasi pertama temuan.
     *
     * @param  array<string, mixed>  $isian
     */
    private function buatPenanggungJawab(LhpInspektoratTemuan $temuan, array $isian): LhpInspektoratPenanggungJawab
    {
        return $temuan->rekomendasis()->orderBy('id')->firstOrFail()->penanggungJawabs()->create([...$isian, 'lhp_inspektorat_temuan_id' => $temuan->id]);
    }

    private function buatLhp(string $status = 'draft'): LhpInspektorat
    {
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload()));

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $lhp->update(['status' => $status]);

        return $lhp->refresh();
    }

    public function test_pengelola_dapat_membuat_lhp_dengan_rekomendasi_dan_dokumen(): void
    {
        Storage::fake('local');

        $payload = $this->payload();
        $payload['rekomendasi'][0]['dokumen'] = [
            UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('foto-sts.jpg', 50, 'image/jpeg'),
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload))
            ->assertRedirect(route('lhp-inspektorat.temuan', LhpInspektorat::max('id') ?? 1))
            ->assertSessionHas('success');

        $lhp = LhpInspektorat::first();
        $this->assertNotNull($lhp);
        $this->assertSame('draft', $lhp->status);
        $this->assertSame(['Perjalanan Dinas Tidak Efektif'], $lhp->temuans->pluck('judul_temuan')->all());
        $this->assertSame('600000.00', $lhp->temuans->first()->nilai_temuan);
        $this->assertSame([$lhp->temuans->first()->id], $lhp->rekomendasis->pluck('lhp_inspektorat_temuan_id')->unique()->values()->all());
        $this->assertSame(2, $lhp->jumlah_rekomendasi);
        $this->assertSame(1, $lhp->jumlah_selesai);
        $this->assertSame(1, $lhp->jumlah_dalam_proses);
        $this->assertSame(0, $lhp->jumlah_belum_ditindaklanjuti);
        $this->assertSame(1, $lhp->jumlah_sisa);
        $this->assertCount(2, $lhp->rekomendasis);
        $berkas = $lhp->rekomendasis->first()->berkasDokumen;
        $this->assertSame(['bukti.pdf', 'foto-sts.jpg'], $berkas->pluck('file_name')->all());
        $this->assertNull($lhp->rekomendasis->first()->dokumen_path);
        $berkas->each(fn ($dokumen) => Storage::assertExists($dokumen->file_path));

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertSee(route('lhp-inspektorat.tlhp.unduh', $berkas[0]->id))
            ->assertSee(route('lhp-inspektorat.tlhp.unduh', $berkas[1]->id));
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.tlhp.unduh', $berkas[1]->id))
            ->assertDownload('foto-sts.jpg');
    }

    public function test_tambah_lhp_langsung_dengan_beberapa_temuan(): void
    {
        Storage::fake('local');

        $payload = $this->payload();
        $temuanKedua = [
            'judul_temuan' => 'Pajak belum disetor',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '1.250.000',
            'uraian_ringkas_penyebab' => 'Bendahara lalai',
            'rekomendasi' => [
                3 => [
                    ...$payload['rekomendasi'][0],
                    'uraian_rekomendasi' => 'setor pajak',
                    'dokumen' => [UploadedFile::fake()->create('sts.pdf', 50, 'application/pdf')],
                ],
            ],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload, [5 => $temuanKedua]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $this->assertSame(1, LhpInspektorat::count());
        $this->assertSame(['Perjalanan Dinas Tidak Efektif', 'Pajak belum disetor'], $lhp->temuans->pluck('judul_temuan')->all());
        $this->assertSame('1250000.00', $lhp->temuans[1]->nilai_temuan);
        $this->assertSame(['setor pajak'], $lhp->temuans[1]->rekomendasis->pluck('uraian_rekomendasi')->all());
        Storage::assertExists($lhp->temuans[1]->rekomendasis->first()->berkasDokumen()->value('file_path'));
        $this->assertSame(3, $lhp->jumlah_rekomendasi);
    }

    public function test_tambah_lhp_menyimpan_upload_tlhp_beberapa_file_dengan_keterangan(): void
    {
        Storage::fake('local');

        $data = $this->bentukTambahLhp($this->payload());
        $data['tlhp'] = [
            0 => [
                'berkas' => [
                    UploadedFile::fake()->create('surat-tlhp.pdf', 40, 'application/pdf'),
                    UploadedFile::fake()->image('foto-bukti.jpg'),
                ],
                'keterangan' => 'Surat tindak lanjut dan foto bukti',
            ],
            4 => [
                'berkas' => [UploadedFile::fake()->create('sts.pdf', 10, 'application/pdf')],
                'keterangan' => '',
            ],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $data)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $berkas = $lhp->berkasTlhp()->orderBy('id')->get();

        $this->assertSame(['surat-tlhp.pdf', 'foto-bukti.jpg', 'sts.pdf'], $berkas->pluck('file_name')->all());
        $this->assertSame(['Surat tindak lanjut dan foto bukti', 'Surat tindak lanjut dan foto bukti', null], $berkas->pluck('keterangan')->all());
        $this->assertSame([Document::JENIS_TLHP], $berkas->pluck('document_type')->unique()->values()->all());
        $berkas->each(fn (Document $dokumen) => Storage::assertExists($dokumen->file_path));
        $this->assertSame(1, $lhp->temuans()->count());
    }

    public function test_tambah_lhp_tanpa_upload_tlhp_tetap_berhasil(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload()))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_upload_tlhp_menolak_keterangan_tanpa_file_dan_tipe_tidak_diizinkan(): void
    {
        Storage::fake('local');

        $data = $this->bentukTambahLhp($this->payload());
        $data['tlhp'] = [['keterangan' => 'lupa pilih file']];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $data)
            ->assertSessionHasErrors('tlhp.0.berkas');

        $data['tlhp'] = [['berkas' => [UploadedFile::fake()->create('skrip.exe', 5)]]];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $data)
            ->assertSessionHasErrors('tlhp.0.berkas.0');

        $this->assertDatabaseCount('lhp_inspektorats', 0);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_form_tambah_lhp_memuat_upload_tlhp_sebelum_temuan(): void
    {
        $html = $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertOk()
            ->assertSee('Upload LHP')
            ->assertSee('name="tlhp[0][berkas][]"', false)
            ->assertSee('name="tlhp[0][keterangan]"', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'data-tambah-temuan-baru'), strpos($html, 'Upload LHP'));
        $this->assertLessThan(strpos($html, 'name="temuan[0][judul_temuan]"'), strpos($html, 'name="tlhp[0][berkas][]"'));
    }

    public function test_kelola_lhp_dapat_menambah_mengunduh_dan_menghapus_file_tlhp(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.tlhp.store', $lhp->id), [
                '_form' => 'tlhp',
                'tlhp' => [['berkas' => [UploadedFile::fake()->create('laporan-tl.pdf', 20, 'application/pdf')], 'keterangan' => 'Laporan TL tahap 1']],
            ])
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSessionHas('success');

        $berkas = $lhp->berkasTlhp()->firstOrFail();
        Storage::assertExists($berkas->file_path);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertOk()
            ->assertSee('laporan-tl.pdf')
            ->assertSee('Laporan TL tahap 1');

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.tlhp.unduh', $berkas->id))
            ->assertOk()
            ->assertDownload('laporan-tl.pdf');

        $pratinjau = $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.tlhp.pratinjau', $berkas->id))
            ->assertOk();
        $this->assertStringStartsWith('inline', $pratinjau->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $pratinjau->headers->get('Content-Type'));

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkas->id]))
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));

        $this->assertDatabaseMissing('documents', ['id' => $berkas->id]);
        Storage::assertMissing($berkas->file_path);
    }

    public function test_kelola_upload_tlhp_tanpa_file_ditolak(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.tlhp.store', $lhp->id), ['_form' => 'tlhp', 'tlhp' => [['keterangan' => '']]])
            ->assertSessionHasErrors('tlhp');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_file_tlhp_lhp_setuju_tidak_bisa_ditambah_atau_dihapus_tapi_tampil_di_detail(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.tlhp.store', $lhp->id), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('final.pdf', 5, 'application/pdf')]]],
        ]);
        $berkas = $lhp->berkasTlhp()->firstOrFail();
        $lhp->update(['status' => 'setuju']);

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.tlhp.store', $lhp->id), ['tlhp' => [['berkas' => [UploadedFile::fake()->create('lain.pdf', 5, 'application/pdf')]]]])
            ->assertForbidden();
        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkas->id]))
            ->assertForbidden();

        $this->assertSame(['final.pdf'], $lhp->berkasTlhp()->pluck('file_name')->all());

        $verifikator = $this->buatUser('Verifikator');
        $this->actingAs($verifikator)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertOk()
            ->assertSee('Upload LHP')
            ->assertSee('final.pdf');
        $this->actingAs($verifikator)
            ->get(route('lhp-inspektorat.tlhp.unduh', $berkas->id))
            ->assertOk();
        $this->actingAs($verifikator)
            ->post(route('lhp-inspektorat.tlhp.store', $lhp->id), [])
            ->assertForbidden();
    }

    public function test_hapus_lhp_ikut_menghapus_file_tlhp(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.tlhp.store', $lhp->id), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]]],
        ]);
        $berkas = $lhp->berkasTlhp()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.destroy', $lhp->id))
            ->assertRedirect(route('lhp-inspektorat.index'));

        $this->assertDatabaseCount('documents', 0);
        Storage::assertMissing($berkas->file_path);
    }

    public function test_form_tambah_lhp_menampilkan_akumulasi_temuan_di_bawah_tombol_tambah_temuan(): void
    {
        $html = $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertOk()
            ->assertSee('Akumulasi Temuan')
            ->assertSee('data-akumulasi="jumlah_temuan"', false)
            ->assertSee('data-akumulasi="nilai_temuan"', false)
            ->assertSee('data-akumulasi="jumlah_sisa"', false)
            ->assertSee('data-akumulasi="nilai_belum_ditindaklanjuti"', false)
            ->getContent();

        $this->assertGreaterThan(strpos($html, 'data-tambah-temuan-baru'), strpos($html, 'data-akumulasi-temuan'));
    }

    public function test_tambah_lhp_menyimpan_upload_tlhp_per_rekomendasi(): void
    {
        Storage::fake('local');

        $payload = $this->payload();
        $payload['rekomendasi'][0]['tlhp'] = [['berkas' => [UploadedFile::fake()->create('tl-rekomendasi-1.pdf', 20, 'application/pdf')], 'keterangan' => 'TL rekomendasi pertama']];
        $rekomendasiKedua = Arr::except($payload['rekomendasi'][0], 'tlhp');
        $temuanKedua = [
            'judul_temuan' => 'Pajak belum disetor',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '1.000.000',
            'uraian_ringkas_penyebab' => 'Bendahara lalai',
            'rekomendasi' => [
                $rekomendasiKedua,
                4 => [...$rekomendasiKedua, 'tlhp' => [
                    2 => ['berkas' => [UploadedFile::fake()->create('sts.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('ssp.pdf', 10, 'application/pdf')], 'keterangan' => 'Bukti setor'],
                ]],
            ],
        ];
        $data = [
            ...$this->bentukTambahLhp($payload, [7 => $temuanKedua]),
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('lhp.pdf', 10, 'application/pdf')]]],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $data)
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        [$rekomendasiPertama] = $lhp->temuans[0]->rekomendasis;
        [$tanpaTlhp, $denganTlhp] = $lhp->temuans[1]->rekomendasis;
        $this->assertSame(['lhp.pdf'], $lhp->berkasTlhp()->pluck('file_name')->all());
        $this->assertSame(0, $lhp->temuans[0]->berkasTlhp()->count(), 'File TLHP kini milik rekomendasi, bukan temuan.');
        $this->assertSame(['tl-rekomendasi-1.pdf'], $rekomendasiPertama->berkasTlhp()->pluck('file_name')->all());
        $this->assertSame('TL rekomendasi pertama', $rekomendasiPertama->berkasTlhp()->value('keterangan'));
        $this->assertSame(0, $tanpaTlhp->berkasTlhp()->count());
        $this->assertSame(['sts.pdf', 'ssp.pdf'], $denganTlhp->berkasTlhp()->pluck('file_name')->all());
        $this->assertSame(['Bukti setor'], $denganTlhp->berkasTlhp()->pluck('keterangan')->unique()->values()->all());
        $denganTlhp->berkasTlhp->each(fn (Document $dokumen) => Storage::assertExists($dokumen->file_path));

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertOk()
            ->assertSeeInOrder(['Rekomendasi 1', 'Upload TLHP (1)', 'tl-rekomendasi-1.pdf', 'TL rekomendasi pertama']);
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.tlhp.unduh', $denganTlhp->berkasTlhp()->value('id')))
            ->assertDownload('sts.pdf');
    }

    public function test_upload_tlhp_temuan_menolak_keterangan_tanpa_file(): void
    {
        $data = $this->bentukTambahLhp($this->payload());
        $data['temuan'][0]['rekomendasi'][0]['tlhp'] = [['keterangan' => 'tanpa file']];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $data)
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.tlhp.0.berkas');

        $this->assertDatabaseCount('lhp_inspektorats', 0);
    }

    public function test_form_tambah_lhp_menyembunyikan_upload_tlhp_dan_menampilkan_penanggung_jawab(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertOk()
            ->assertSee('data-rekomendasi-kartu', false)
            ->assertDontSee('Upload TLHP')
            ->assertDontSee('name="temuan[0][rekomendasi][0][tlhp][0][berkas][]"', false)
            ->assertDontSee('name="temuan[0][rekomendasi][0][tlhp][0][keterangan]"', false)
            ->assertSee('name="temuan[0][rekomendasi][__INDEX__][penanggung_jawab][__PJ__][nama]"', false)
            ->assertDontSee('name="temuan[0][tlhp][0][berkas][]"', false)
            ->assertDontSee('name="temuan[0][penanggung_jawab]', false)
            ->assertDontSee('data-rekap-temuan', false)
            ->assertDontSee('name="temuan[0][nilai_selesai]"', false);
    }

    public function test_jenis_rekomendasi_administrasi_disimpan_dan_mengubah_label_nominal_menjadi_jumlah(): void
    {
        $data = $this->bentukTambahLhp($this->payload(['nilai_temuan' => '250.000']));
        $data['temuan'][0]['rekomendasi'][0]['jenis_rekomendasi'] = 'administrasi';
        $data['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [
            ['nama' => 'Petugas Administrasi', 'nilai_temuan' => '250.001', 'nilai_selesai' => '100.000'],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $data)
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $rekomendasi = $lhp->rekomendasis()->firstOrFail();
        $this->assertSame('administrasi', $rekomendasi->jenis_rekomendasi);
        // Penanggung jawab Administrasi tidak bernilai rupiah: tidak ikut nominal temuan maupun rekap LHP.
        $this->assertSame(['0.00', '0.00', '0.00'], [$lhp->nilai_selesai, $lhp->nilai_dalam_proses, $lhp->nilai_belum_ditindaklanjuti]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertSee('value="administrasi" selected', false)
            ->assertSee('data-pj-label-administrasi="Jumlah Temuan"', false)
            ->assertSee('data-pj-label-uang="Nilai Temuan (Rp)"', false);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertDontSee('Total Nilai Temuan penanggung jawab rekomendasi Uang');
    }

    public function test_administrasi_tidak_dihitung_dalam_pemeriksaan_total_rekomendasi_uang(): void
    {
        $payload = $this->payload(['nilai_temuan' => '600.000']);
        $payload['rekomendasi'][0]['penanggung_jawab'] = [['nama' => 'Budi', 'nilai_temuan' => '600.000']];
        $payload['rekomendasi'][1]['jenis_rekomendasi'] = 'administrasi';
        $payload['rekomendasi'][1]['penanggung_jawab'] = [['nama' => 'Petugas', 'nilai_temuan' => '250.001']];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload))
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $this->assertSame(['uang', 'administrasi'], $lhp->rekomendasis->pluck('jenis_rekomendasi')->all());
        $temuan = $lhp->temuans()->firstOrFail();
        $this->assertSame(['600000.00', '0.00', '600000.00'], [$temuan->nilai_selesai, $temuan->nilai_dalam_proses, $temuan->nilai_belum_ditindaklanjuti]);
        $this->assertSame(['600000.00', '0.00', '600000.00'], [$lhp->nilai_selesai, $lhp->nilai_dalam_proses, $lhp->nilai_belum_ditindaklanjuti]);

        $lhp->update(['status' => LhpInspektorat::STATUS_SETUJU]);
        $this->actingAs($this->pengelola)
            ->get(route('laporan-inspektorat.show', ['rincian-kerugian', 'tahun' => 2023]))
            ->assertOk()
            ->assertSee('Budi')
            ->assertDontSee('Petugas');
    }

    public function test_edit_temuan_tidak_mencocokkan_penanggung_jawab_administrasi_dengan_nilai_temuan(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        $temuan->rekomendasis()->firstOrFail()->update(['jenis_rekomendasi' => 'administrasi']);
        $this->buatPenanggungJawab($temuan, ['nama' => 'Petugas', 'nilai_temuan' => 600000]);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.temuan.update', [$lhp->id, $temuan->id]), [
                'judul_temuan' => $temuan->judul_temuan,
                'temuan_id' => $temuan->temuan_id,
                'nilai_temuan' => '250.000',
                'uraian_ringkas_penyebab' => $temuan->uraian_ringkas_penyebab,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('250000.00', $temuan->refresh()->nilai_temuan);
    }

    public function test_kelola_upload_tlhp_per_temuan_tambah_tampil_unduh_dan_hapus(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhp->id, $temuan->id]), [
                '_form' => 'tlhp-temuan-'.$temuan->id,
                'tlhp' => [['berkas' => [UploadedFile::fake()->create('tl-kelola.pdf', 10, 'application/pdf')], 'keterangan' => 'TL dari kelola']],
            ])
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSessionHas('success');

        $berkas = $temuan->berkasTlhp()->firstOrFail();
        $this->assertSame(0, $lhp->berkasTlhp()->count(), 'File TLHP temuan tidak masuk ke Upload LHP.');

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertOk()
            ->assertSee('Upload LHP')
            ->assertSeeInOrder(['File TLHP Temuan 1 (1)', 'tl-kelola.pdf', 'TL dari kelola'])
            ->assertDontSee('Upload TLHP Temuan')
            ->assertDontSee('name="temuan_'.$temuan->id.'_tlhp[0][berkas][]"', false)
            ->assertDontSee('name="temuan_baru_tlhp[0][berkas][]"', false);
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertOk()
            ->assertSeeInOrder(['File TLHP Temuan (1)', 'tl-kelola.pdf']);
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.tlhp.unduh', $berkas->id))
            ->assertDownload('tl-kelola.pdf');

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkas->id]))
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));

        $this->assertDatabaseMissing('documents', ['id' => $berkas->id]);
        Storage::assertMissing($berkas->file_path);
    }

    public function test_kelola_upload_tlhp_temuan_tanpa_file_ditolak_dan_temuan_lhp_lain_tidak_bisa(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload(['nomor_lhp' => 'LAIN/002'])));
        $lhpLain = LhpInspektorat::latest('id')->firstOrFail();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhp->id, $temuan->id]), ['tlhp' => [['keterangan' => '']]])
            ->assertSessionHasErrors('tlhp');
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhpLain->id, $temuan->id]), [
                'tlhp' => [['berkas' => [UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')]]],
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_file_tlhp_temuan_hanya_bisa_dihapus_lewat_lhp_pemiliknya(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhp->id, $temuan->id]), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]]],
        ]);
        $berkas = $temuan->berkasTlhp()->firstOrFail();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload(['nomor_lhp' => 'LAIN/003'])));
        $lhpLain = LhpInspektorat::latest('id')->firstOrFail();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.tlhp.destroy', [$lhpLain->id, $berkas->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('documents', ['id' => $berkas->id]);
    }

    public function test_tambah_temuan_di_kelola_dengan_upload_tlhp(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.temuan.store', $lhp->id), [
                'judul_temuan' => 'Temuan baru',
                'temuan_id' => Temuan::value('id'),
                'nilai_temuan' => '500.000',
                'uraian_ringkas_penyebab' => 'Sebab',
                'rekomendasi' => [$this->payload()['rekomendasi'][0]],
                'tlhp' => [['berkas' => [UploadedFile::fake()->create('baru.pdf', 5, 'application/pdf')], 'keterangan' => 'TL temuan baru']],
            ])
            ->assertSessionHasNoErrors();

        $temuanBaru = $lhp->temuans()->where('judul_temuan', 'Temuan baru')->firstOrFail();
        $this->assertSame(['baru.pdf'], $temuanBaru->berkasTlhp()->pluck('file_name')->all());
        $this->assertSame(0, $lhp->berkasTlhp()->count());
    }

    public function test_hapus_temuan_dan_hapus_lhp_ikut_menghapus_file_tlhp_temuan(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        $unggah = fn (int $temuanId, string $nama) => $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhp->id, $temuanId]), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create($nama, 5, 'application/pdf')]]],
        ]);
        $unggah($temuan->id, 'satu.pdf');
        $berkasSatu = $temuan->berkasTlhp()->firstOrFail();

        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.temuan.destroy', [$lhp->id, $temuan->id]));
        $this->assertDatabaseMissing('documents', ['id' => $berkasSatu->id]);
        Storage::assertMissing($berkasSatu->file_path);

        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.temuan.store', $lhp->id), [
            'judul_temuan' => 'Temuan pengganti',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '1',
            'uraian_ringkas_penyebab' => 'Sebab',
            'rekomendasi' => [$this->payload()['rekomendasi'][0]],
        ]);
        $temuanBaru = $lhp->temuans()->firstOrFail();
        $unggah($temuanBaru->id, 'dua.pdf');
        $berkasDua = $temuanBaru->berkasTlhp()->firstOrFail();

        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.destroy', $lhp->id));
        $this->assertDatabaseCount('documents', 0);
        Storage::assertMissing($berkasDua->file_path);
    }

    public function test_tambah_lhp_menolak_temuan_tambahan_tanpa_rekomendasi(): void
    {
        $temuanKedua = [
            'judul_temuan' => 'Temuan tanpa rekomendasi',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '0',
            'uraian_ringkas_penyebab' => 'Penyebab',
        ];

        $this->actingAs($this->pengelola)
            ->from(route('lhp-inspektorat.create'))
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload(), [$temuanKedua]))
            ->assertRedirect(route('lhp-inspektorat.create'))
            ->assertSessionHasErrors('temuan.1.rekomendasi');

        $this->assertSame(0, LhpInspektorat::count());

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertSee('value="Temuan tanpa rekomendasi"', false)
            ->assertSee('rekomendasi pertama');
    }

    public function test_form_tambah_lhp_memiliki_tombol_tambah_temuan(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertOk()
            ->assertSee('+ Temuan')
            ->assertSee('name="temuan[0][judul_temuan]"', false)
            ->assertSee('name="temuan[0][rekomendasi][0][uraian_rekomendasi]"', false)
            ->assertSee('name="temuan[__TEMUAN__][rekomendasi][__INDEX__][uraian_rekomendasi]"', false);
    }

    public function test_tambah_lhp_menyimpan_penanggung_jawab_dan_detail_menampilkannya(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'nilai_temuan' => '600.000',
                'nilai_selesai' => '999.999',
                'penanggung_jawab' => [
                    ['nama' => 'Budi Santoso', 'nilai_temuan' => '400.000', 'nilai_selesai' => '150.000', 'nilai_belum' => '250.000'],
                    ['nama' => 'Siti Aminah', 'nilai_temuan' => '200.000', 'nilai_selesai' => '', 'nilai_belum' => '200.000'],
                ],
            ])))
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $temuan = $lhp->temuans()->firstOrFail();
        $this->assertSame(
            [['Budi Santoso', '400000.00', '150000.00', '250000.00'], ['Siti Aminah', '200000.00', '0.00', '200000.00']],
            $temuan->penanggungJawabs->map(fn ($baris) => [$baris->nama, $baris->nilai_temuan, $baris->nilai_selesai, $baris->nilai_belum])->all(),
        );
        // Nominal temuan (dan rekap LHP) dari total penanggung jawab: Selesai = Nilai Temuan,
        // Dalam Proses = Nilai Selesai/Setoran, Belum Ditindaklanjuti = Nilai Belum.
        $this->assertSame(['600000.00', '150000.00', '450000.00'], [$temuan->nilai_selesai, $temuan->nilai_dalam_proses, $temuan->nilai_belum_ditindaklanjuti]);
        $lhp->refresh();
        $this->assertSame(['600000.00', '150000.00', '450000.00'], [$lhp->nilai_selesai, $lhp->nilai_dalam_proses, $lhp->nilai_belum_ditindaklanjuti]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertOk()
            ->assertSeeInOrder(['Total Nilai Temuan penanggung jawab rekomendasi Uang: Rp 600.000', '(sesuai dengan Nilai Temuan).',
                'Rekomendasi 1', 'Penanggung Jawab (2)', 'Nilai Temuan', 'Nilai Selesai/Setoran', 'Nilai Belum',
                'Budi Santoso', 'Rp 400.000', 'Rp 150.000', 'Rp 250.000',
                'Siti Aminah', 'Rp 200.000', 'Rp 0', 'Rp 200.000',
                'Total', 'Rp 600.000', 'Rp 150.000', 'Rp 450.000']);
    }

    public function test_penanggung_jawab_per_rekomendasi_dijumlah_per_temuan(): void
    {
        $payload = $this->payload(['nilai_temuan' => '600.000']);
        $payload['rekomendasi'][0]['penanggung_jawab'] = [['nama' => 'Budi', 'nilai_temuan' => '400.000', 'nilai_selesai' => '100.000']];
        $payload['rekomendasi'][1]['penanggung_jawab'] = [['nama' => 'Siti', 'nilai_temuan' => '100.000']];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload))
            ->assertSessionHasErrors(['temuan.0.penanggung_jawab' => 'Temuan 1: total Nilai Temuan penanggung jawab (Rp 500.000) harus sama dengan Nilai Temuan (Rp 600.000). Selisih Rp 100.000.']);
        $this->assertDatabaseCount('lhp_inspektorats', 0);

        $payload['rekomendasi'][1]['penanggung_jawab'][0]['nilai_temuan'] = '200.000';
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload))
            ->assertSessionHasNoErrors();

        $temuan = LhpInspektorat::latest('id')->firstOrFail()->temuans()->firstOrFail();
        [$rekomendasiPertama, $rekomendasiKedua] = $temuan->rekomendasis;
        $this->assertSame(['Budi'], $rekomendasiPertama->penanggungJawabs()->pluck('nama')->all());
        $this->assertSame(['Siti'], $rekomendasiKedua->penanggungJawabs()->pluck('nama')->all());
        $this->assertSame([$temuan->id], $temuan->penanggungJawabs()->distinct()->pluck('lhp_inspektorat_temuan_id')->all());
        // Selesai = total Nilai Temuan, Dalam Proses = total Nilai Selesai/Setoran, Belum = total Nilai Belum (semua rekomendasi).
        $this->assertSame(['600000.00', '100000.00', '500000.00'], [$temuan->nilai_selesai, $temuan->nilai_dalam_proses, $temuan->nilai_belum_ditindaklanjuti]);
    }

    public function test_edit_lhp_menghapus_rekomendasi_beserta_penanggung_jawab_dokumen_dan_tlhp_nya(): void
    {
        Storage::fake('local');
        $payload = $this->payload(['nilai_temuan' => '600.000']);
        $payload['rekomendasi'][0]['penanggung_jawab'] = [['nama' => 'Budi', 'nilai_temuan' => '400.000']];
        $payload['rekomendasi'][1]['penanggung_jawab'] = [[
            'nama' => 'Siti', 'nilai_temuan' => '200.000', 'nilai_selesai' => '50.000',
            'dokumen' => [['berkas' => [UploadedFile::fake()->create('sts-siti.pdf', 5, 'application/pdf')]]],
        ]];
        $payload['rekomendasi'][1]['tlhp'] = [['berkas' => [UploadedFile::fake()->create('tl-kedua.pdf', 5, 'application/pdf')]]];
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload))->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $temuan = $lhp->temuans()->firstOrFail();
        $rekomendasiKedua = $temuan->rekomendasis[1];
        $fileDibuang = [...$rekomendasiKedua->berkasTlhp()->pluck('file_path'), ...$rekomendasiKedua->penanggungJawabs()->firstOrFail()->berkasDokumen()->pluck('file_path')];
        $this->assertCount(2, $fileDibuang);

        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['nilai_temuan'] = '400.000';
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [['id' => $temuan->rekomendasis[0]->penanggungJawabs()->value('id'), 'nama' => 'Budi', 'nilai_temuan' => '400.000']];
        unset($isian['temuan'][0]['rekomendasi'][1]);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();

        $this->assertSame(['Budi'], $temuan->penanggungJawabs()->pluck('nama')->all());
        $this->assertDatabaseMissing('lhp_inspektorat_rekomendasis', ['id' => $rekomendasiKedua->id]);
        foreach ($fileDibuang as $path) {
            Storage::assertMissing($path);
            $this->assertDatabaseMissing('documents', ['file_path' => $path]);
        }
        $temuan->refresh();
        $this->assertSame(['400000.00', '0.00', '400000.00'], [$temuan->nilai_selesai, $temuan->nilai_dalam_proses, $temuan->nilai_belum_ditindaklanjuti]);
    }

    public function test_tambah_lhp_menolak_total_penanggung_jawab_yang_tidak_sama_dengan_nilai_temuan(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'nilai_temuan' => '600.000',
                'penanggung_jawab' => [['nama' => 'Budi Santoso', 'nilai_temuan' => '500.000']],
            ])))
            ->assertSessionHasErrors(['temuan.0.penanggung_jawab' => 'Temuan 1: total Nilai Temuan penanggung jawab (Rp 500.000) harus sama dengan Nilai Temuan (Rp 600.000). Selisih Rp 100.000.']);

        $this->assertDatabaseCount('lhp_inspektorats', 0);
        $this->assertDatabaseCount('lhp_inspektorat_penanggung_jawabs', 0);
    }

    public function test_penanggung_jawab_wajib_nama_dan_nilai_temuan_tapi_daftarnya_boleh_kosong(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'penanggung_jawab' => [['nama' => '', 'nilai_temuan' => '', 'nilai_selesai' => 'abc']],
            ])))
            ->assertSessionHasErrors(['temuan.0.rekomendasi.0.penanggung_jawab.0.nama', 'temuan.0.rekomendasi.0.penanggung_jawab.0.nilai_temuan', 'temuan.0.rekomendasi.0.penanggung_jawab.0.nilai_selesai']);

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload()))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('lhp_inspektorat_penanggung_jawabs', 0);
    }

    public function test_nilai_belum_penanggung_jawab_dihitung_otomatis_dan_setoran_tidak_boleh_melebihi_nilai_temuan(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'nilai_temuan' => '600.000',
                'penanggung_jawab' => [['nama' => 'Budi', 'nilai_temuan' => '600.000', 'nilai_selesai' => '700.000']],
            ])))
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.penanggung_jawab.0.nilai_selesai');
        $this->assertDatabaseCount('lhp_inspektorat_penanggung_jawabs', 0);

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'nilai_temuan' => '600.000',
                'penanggung_jawab' => [['nama' => 'Budi', 'nilai_temuan' => '600.000', 'nilai_selesai' => '250.000', 'nilai_belum' => '999.999']],
            ])))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lhp_inspektorat_penanggung_jawabs', ['nama' => 'Budi', 'nilai_selesai' => 250000, 'nilai_belum' => 350000]);
    }

    public function test_edit_lhp_dapat_menambahkan_setoran_dan_dokumen_ke_penanggung_jawab_lama(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans->firstOrFail();
        $penanggungJawab = $this->buatPenanggungJawab($temuan, [
            'nama' => 'Budi',
            'nilai_temuan' => 600000,
            'nilai_selesai' => 100000,
            'nilai_belum' => 500000,
        ]);
        $setoranAwal = $penanggungJawab->setorans()->create(['nilai_selesai' => 100000]);
        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [[
            'id' => $penanggungJawab->id,
            'nama' => 'Budi',
            'nilai_temuan' => '600.000',
            'setoran_dikirim' => '1',
            'setoran' => [
                ['id' => $setoranAwal->id, 'nilai_selesai' => '100.000'],
                [
                    'nilai_selesai' => '150.000',
                    'dokumen' => [[
                        'berkas' => [UploadedFile::fake()->create('sts-tahap-2.pdf', 5, 'application/pdf')],
                        'keterangan' => 'STS tahap 2',
                    ]],
                ],
            ],
        ]];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();

        $penanggungJawab->refresh();
        $setoranBaru = $penanggungJawab->setorans()->where('nilai_selesai', 150000)->firstOrFail();
        $berkas = $setoranBaru->berkasDokumen()->firstOrFail();
        $this->assertSame(['250000.00', '350000.00'], [$penanggungJawab->nilai_selesai, $penanggungJawab->nilai_belum]);
        $this->assertSame(['100000.00', '150000.00'], $penanggungJawab->setorans()->orderBy('id')->pluck('nilai_selesai')->all());
        $this->assertDatabaseHas('documents', [
            'documentable_id' => $penanggungJawab->id,
            'lhp_inspektorat_penanggung_jawab_setoran_id' => $setoranBaru->id,
            'keterangan' => 'STS tahap 2',
        ]);
        Storage::assertExists($berkas->file_path);
    }

    public function test_total_setoran_baru_tidak_boleh_melebihi_nilai_temuan_penanggung_jawab(): void
    {
        $lhp = $this->buatLhp();
        $penanggungJawab = $this->buatPenanggungJawab($lhp->temuans->firstOrFail(), [
            'nama' => 'Budi',
            'nilai_temuan' => 600000,
            'nilai_selesai' => 0,
            'nilai_belum' => 600000,
        ]);
        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [[
            'id' => $penanggungJawab->id,
            'nama' => 'Budi',
            'nilai_temuan' => '600.000',
            'setoran_dikirim' => '1',
            'setoran' => [
                ['nilai_selesai' => '400.000'],
                ['nilai_selesai' => '250.000'],
            ],
        ]];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.penanggung_jawab.0.setoran');

        $this->assertSame('0.00', $penanggungJawab->refresh()->nilai_selesai);
    }

    public function test_menghapus_setoran_ikut_menghapus_dokumen_dan_menghitung_ulang_jumlah_belum(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $penanggungJawab = $this->buatPenanggungJawab($lhp->temuans->firstOrFail(), [
            'nama' => 'Budi',
            'nilai_temuan' => 600000,
            'nilai_selesai' => 100000,
            'nilai_belum' => 500000,
        ]);
        $setoran = $penanggungJawab->setorans()->create(['nilai_selesai' => 100000]);
        $path = 'lhp-dokumen/bukti-setoran.pdf';
        Storage::disk('local')->put($path, 'bukti');
        $berkas = $penanggungJawab->documents()->create([
            'lhp_inspektorat_penanggung_jawab_setoran_id' => $setoran->id,
            'document_type' => Document::JENIS_PENANGGUNG_JAWAB,
            'file_name' => 'bukti-setoran.pdf',
            'file_path' => $path,
            'disk' => 'local',
        ]);
        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [[
            'id' => $penanggungJawab->id,
            'nama' => 'Budi',
            'nilai_temuan' => '600.000',
            'setoran_dikirim' => '1',
            'setoran' => [],
        ]];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('lhp_inspektorat_penanggung_jawab_setorans', ['id' => $setoran->id]);
        $this->assertDatabaseMissing('documents', ['id' => $berkas->id]);
        $this->assertSame(['0.00', '600000.00'], [$penanggungJawab->refresh()->nilai_selesai, $penanggungJawab->nilai_belum]);
        Storage::assertMissing($path);
    }

    public function test_form_tambah_dan_edit_memuat_daftar_penanggung_jawab(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertOk()
            ->assertSee('+ Penanggung Jawab')
            ->assertSee('temuan[0][rekomendasi][0][penanggung_jawab][__PJ__][nama]', false)
            ->assertSee('temuan[__TEMUAN__][rekomendasi][0][penanggung_jawab][__PJ__][nilai_temuan]', false)
            ->assertSee('temuan[0][rekomendasi][0][penanggung_jawab][__PJ__][setoran][0][nilai_selesai]', false)
            ->assertDontSee('temuan[0][rekomendasi][0][penanggung_jawab][__PJ__][nilai_belum]', false)
            ->assertSee('data-pj-nilai="nilai_belum"', false)
            ->assertSee('Nilai Selesai/Setoran (Rp)');

        $lhp = $this->buatLhp();
        $this->buatPenanggungJawab($lhp->temuans->first(), ['nama' => 'Budi Santoso', 'nilai_temuan' => 600000, 'nilai_selesai' => 100000, 'nilai_belum' => 500000]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertOk()
            ->assertSee('name="temuan[0][rekomendasi][0][penanggung_jawab][0][nama]"', false)
            ->assertSee('value="Budi Santoso"', false)
            ->assertSeeInOrder(['value="600.000"', 'value="100.000"', 'value="500.000"'], false);
    }

    public function test_edit_lhp_mengganti_daftar_penanggung_jawab_dan_menolak_total_tidak_sesuai(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans->first();
        $this->buatPenanggungJawab($temuan, ['nama' => 'Lama', 'nilai_temuan' => 600000]);

        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['nilai_temuan'] = '900.000';
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [['nama' => 'Baru', 'nilai_temuan' => '600.000', 'nilai_selesai' => '600.000', 'nilai_belum' => '0']];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasErrors('temuan.0.penanggung_jawab');
        $this->assertSame(['Lama'], $temuan->penanggungJawabs()->pluck('nama')->all());
        $this->assertSame('600000.00', $temuan->refresh()->nilai_temuan);

        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'][] = ['nama' => 'Kedua', 'nilai_temuan' => '300.000', 'nilai_selesai' => '0', 'nilai_belum' => '300.000'];
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();
        $this->assertSame(['Baru', 'Kedua'], $temuan->penanggungJawabs()->pluck('nama')->all());
        $this->assertSame(
            [['600000.00', '600000.00', '0.00'], ['300000.00', '0.00', '300000.00']],
            $temuan->penanggungJawabs()->get()->map(fn ($baris) => [$baris->nilai_temuan, $baris->nilai_selesai, $baris->nilai_belum])->all(),
        );

        unset($isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab']);
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $temuan->penanggungJawabs()->count());
    }

    public function test_ubah_nilai_temuan_di_kelola_harus_tetap_sama_dengan_total_penanggung_jawab(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans->first();
        $this->buatPenanggungJawab($temuan, ['nama' => 'Budi Santoso', 'nilai_temuan' => 600000, 'nilai_selesai' => 200000, 'nilai_belum' => 400000]);
        $isian = ['judul_temuan' => 'Judul', 'temuan_id' => Temuan::value('id'), 'uraian_ringkas_penyebab' => 'Uraian'];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.temuan.update', [$lhp->id, $temuan->id]), [...$isian, 'nilai_temuan' => '750.000'])
            ->assertSessionHasErrors('nilai_temuan');
        $this->assertSame('600000.00', $temuan->refresh()->nilai_temuan);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.temuan.update', [$lhp->id, $temuan->id]), [...$isian, 'nilai_temuan' => '600.000', 'nilai_selesai' => '50.000', 'nilai_dalam_proses' => '1', 'nilai_belum_ditindaklanjuti' => '2'])
            ->assertSessionHasNoErrors();
        $temuan->refresh();
        $this->assertSame(['600000.00', '200000.00', '400000.00'], [$temuan->nilai_selesai, $temuan->nilai_dalam_proses, $temuan->nilai_belum_ditindaklanjuti]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSee('data-rekap-dari-pj="nilai_temuan"  readonly tabindex="-1"', false)
            ->assertSee('data-rekap-dari-pj="nilai_selesai"  readonly tabindex="-1"', false)
            ->assertSee('data-rekap-dari-pj="nilai_belum"  readonly tabindex="-1"', false);

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.temuan.destroy', [$lhp->id, $temuan->id]));
        $this->assertDatabaseCount('lhp_inspektorat_penanggung_jawabs', 0);
    }

    public function test_verifikator_hanya_bisa_melihat(): void
    {
        $verifikator = User::factory()->create([
            'role_id' => Role::where('name', 'Verifikator')->value('id'),
            'tahun_aktif' => 2023,
        ]);

        $this->actingAs($verifikator)->get(route('lhp-inspektorat.index'))->assertOk();
        $this->actingAs($verifikator)->get(route('lhp-inspektorat.create'))->assertForbidden();
        $this->actingAs($verifikator)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload()))->assertForbidden();
    }

    public function test_index_menampilkan_data_tahun_aktif(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.index'))
            ->assertOk()
            ->assertSee('DAFTAR LAPORAN HASIL PEMERIKSAAN')
            ->assertSee($lhp->nomor_st)
            ->assertSee('rekomendasi pertama')
            ->assertSee('Draft');
    }

    public function test_baris_lhp_draft_memiliki_tombol_tambah_temuan_dan_lhp_setuju_tidak(): void
    {
        $lhp = $this->buatLhp();
        $tautanTambahTemuan = route('lhp-inspektorat.temuan', $lhp->id).'#tambah-temuan';

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.index'))
            ->assertSee('+ Tambah Temuan pada LHP ini')
            ->assertSee($tautanTambahTemuan, false);

        $lhp->update(['status' => 'setuju']);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.index'))
            ->assertDontSee($tautanTambahTemuan, false);
    }

    public function test_ajukan_mengubah_status_dan_mencatat_submission(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.ajukan', $lhp->id))
            ->assertRedirect(route('lhp-inspektorat.index'))
            ->assertSessionHas('success', 'Data LHP berhasil diajukan!');

        $lhp->refresh();
        $this->assertSame('menunggu_validasi', $lhp->status);
        $this->assertNotNull($lhp->submitted_at);
        $this->assertDatabaseHas('lhp_submissions', [
            'lhp_type' => 'lhp_inspektorat',
            'lhp_id' => $lhp->id,
            'validation_status' => 'menunggu_validasi',
        ]);
    }

    public function test_lhp_menunggu_validasi_tidak_bisa_diubah_atau_diajukan_ulang(): void
    {
        $lhp = $this->buatLhp('menunggu_validasi');

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.edit', $lhp->id))->assertForbidden();
        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.destroy', $lhp->id))->assertForbidden();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.ajukan', $lhp->id))->assertForbidden();
    }

    public function test_verifikator_dapat_menyetujui_lhp_yang_menunggu_validasi(): void
    {
        $lhp = $this->buatLhp('menunggu_validasi');
        $verifikator = User::factory()->create([
            'role_id' => Role::where('name', 'Verifikator')->value('id'),
            'tahun_aktif' => 2023,
        ]);

        $this->actingAs($verifikator)
            ->post(route('lhp-inspektorat.validasi', $lhp->id), [
                'status' => 'setuju',
                'keterangan_validasi' => 'Sudah sesuai dengan prosedur.',
            ])
            ->assertRedirect(route('validasi.index'))
            ->assertSessionHas('success', 'LHP berhasil disetujui.');

        $this->assertSame('setuju', $lhp->refresh()->status);
        $this->assertSame('Sudah sesuai dengan prosedur.', $lhp->keterangan_validasi);
        $this->assertDatabaseHas('lhp_submissions', [
            'lhp_type' => 'lhp_inspektorat',
            'lhp_id' => $lhp->id,
            'validation_status' => 'setuju',
            'validated_by' => $verifikator->id,
        ]);
    }

    public function test_verifikator_dapat_menolak_lhp_yang_menunggu_validasi(): void
    {
        $lhp = $this->buatLhp('menunggu_validasi');
        $verifikator = User::factory()->create([
            'role_id' => Role::where('name', 'Verifikator')->value('id'),
            'tahun_aktif' => 2023,
        ]);

        $this->actingAs($verifikator)
            ->post(route('lhp-inspektorat.validasi', $lhp->id), [
                'status' => 'tolak',
                'keterangan_validasi' => 'Perlu revisi data pendukung.',
            ])
            ->assertRedirect(route('validasi.index'))
            ->assertSessionHas('success', 'LHP ditolak untuk diperbaiki.');

        $this->assertSame('tolak', $lhp->refresh()->status);
        $this->assertSame('Perlu revisi data pendukung.', $lhp->keterangan_validasi);
        $this->assertDatabaseHas('lhp_submissions', [
            'lhp_type' => 'lhp_inspektorat',
            'lhp_id' => $lhp->id,
            'validation_status' => 'tolak',
            'validated_by' => $verifikator->id,
        ]);
    }

    public function test_lhp_tolak_bisa_diubah_dan_diajukan_ulang(): void
    {
        $lhp = $this->buatLhp('tolak');

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.edit', $lhp->id))->assertOk();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.ajukan', $lhp->id))->assertRedirect();
        $this->assertSame('menunggu_validasi', $lhp->refresh()->status);
    }

    public function test_edit_memperbarui_data_lhp(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $this->payload(['judul_laporan' => 'Judul Revisi']))
            ->assertRedirect(route('lhp-inspektorat.index'));

        $this->assertSame('Judul Revisi', $lhp->refresh()->judul_laporan);
    }

    public function test_halaman_edit_menampilkan_semua_temuan_dan_rekomendasi_seperti_form_tambah(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhp->id, $temuan->id]), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('tl-lama.pdf', 5, 'application/pdf')]]],
        ]);
        $rekomendasi = $temuan->rekomendasis()->orderBy('id')->get();

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertOk()
            ->assertSee('Edit LHP Inspektorat')
            ->assertSee('name="_kelola_temuan"', false)
            ->assertSee('name="temuan[0][id]" value="'.$temuan->id.'"', false)
            ->assertSee('value="Perjalanan Dinas Tidak Efektif"', false)
            ->assertSee('name="temuan[0][rekomendasi][0][id]" value="'.$rekomendasi[0]->id.'"', false)
            ->assertSeeInOrder(['rekomendasi pertama', 'rekomendasi kedua'])
            ->assertSee('Upload LHP')
            ->assertDontSee('Upload TLHP')
            ->assertSeeInOrder(['File TLHP Temuan tersimpan (1)', 'tl-lama.pdf'])
            ->assertSee('name="hapus_berkas[]"', false)
            ->assertSee('+ Temuan')
            ->assertSee('+ Rekomendasi')
            ->assertSee('Akumulasi Temuan');
    }

    public function test_edit_lhp_mengubah_menambah_dan_menghapus_temuan_serta_rekomendasi_sekaligus(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.temuan.store', $lhp->id), [
            'judul_temuan' => 'Temuan yang akan dibuang',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '100',
            'uraian_ringkas_penyebab' => 'Sebab',
            'rekomendasi' => [[...$this->payload()['rekomendasi'][0], 'dokumen' => [UploadedFile::fake()->create('dibuang.pdf', 5, 'application/pdf')]]],
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('tlhp-dibuang.pdf', 5, 'application/pdf')]]],
        ]);
        $temuanDibuang = $lhp->temuans()->where('judul_temuan', 'Temuan yang akan dibuang')->firstOrFail();
        $fileDibuang = [$temuanDibuang->rekomendasis()->first()->berkasDokumen()->value('file_path'), $temuanDibuang->berkasTlhp()->value('file_path')];

        $isian = $this->isianFormEdit($lhp);
        $isian['judul_laporan'] = 'Judul LHP Revisi';
        $isian['temuan'][0]['judul_temuan'] = 'Judul temuan revisi';
        $isian['temuan'][0]['nilai_temuan'] = '750.000';
        $isian['temuan'][0]['nilai_selesai'] = '250.000';
        $isian['temuan'][0]['rekomendasi'][0]['uraian_rekomendasi'] = 'rekomendasi pertama direvisi';
        $isian['temuan'][0]['rekomendasi'][0]['dokumen'] = [UploadedFile::fake()->create('bukti-baru.pdf', 5, 'application/pdf')];
        $idRekomendasiKedua = $isian['temuan'][0]['rekomendasi'][1]['id'];
        unset($isian['temuan'][0]['rekomendasi'][1]);
        $isian['temuan'][0]['rekomendasi'][5] = [...$this->payload()['rekomendasi'][1], 'uraian_rekomendasi' => 'rekomendasi baru'];
        $isian['temuan'][0]['rekomendasi'][0]['tlhp'] = [['berkas' => [UploadedFile::fake()->create('tl-edit.pdf', 5, 'application/pdf')], 'keterangan' => 'dari edit']];
        unset($isian['temuan'][1]);
        $isian['temuan'][9] = [
            'judul_temuan' => 'Temuan baru dari edit',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '2.000.000',
            'uraian_ringkas_penyebab' => 'Sebab baru',
            'rekomendasi' => [[...$this->payload()['rekomendasi'][0], 'uraian_rekomendasi' => 'rek temuan baru']],
        ];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lhp-inspektorat.index'));

        $lhp->refresh()->load('temuans.rekomendasis');
        $this->assertSame('Judul LHP Revisi', $lhp->judul_laporan);
        $this->assertSame(['Judul temuan revisi', 'Temuan baru dari edit'], $lhp->temuans->pluck('judul_temuan')->all());
        $this->assertSame('750000.00', $lhp->temuans[0]->nilai_temuan);
        $this->assertSame('250000.00', $lhp->temuans[0]->nilai_selesai);
        $this->assertSame(['rekomendasi pertama direvisi', 'rekomendasi baru'], $lhp->temuans[0]->rekomendasis->pluck('uraian_rekomendasi')->all());
        $this->assertSame(['bukti-baru.pdf'], $lhp->temuans[0]->rekomendasis[0]->berkasDokumen()->pluck('file_name')->all());
        $this->assertDatabaseMissing('lhp_inspektorat_rekomendasis', ['id' => $idRekomendasiKedua]);
        $this->assertSame(['tl-edit.pdf'], $lhp->temuans[0]->rekomendasis[0]->berkasTlhp()->pluck('file_name')->all());
        $this->assertSame(['rek temuan baru'], $lhp->temuans[1]->rekomendasis->pluck('uraian_rekomendasi')->all());
        $this->assertDatabaseMissing('lhp_inspektorat_temuans', ['id' => $temuanDibuang->id]);
        foreach ($fileDibuang as $path) {
            Storage::assertMissing($path);
        }
        $this->assertSame(3, $lhp->jumlah_rekomendasi);
        $this->assertSame(2, $lhp->jumlah_selesai);
        $this->assertSame(1, $lhp->jumlah_dalam_proses);
    }

    public function test_edit_lhp_menghapus_file_yang_dicentang_dan_menambah_upload_lhp(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.tlhp.store', $lhp->id), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('lhp-a.pdf', 5, 'application/pdf'), UploadedFile::fake()->create('lhp-b.pdf', 5, 'application/pdf')]]],
        ]);
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.temuan.tlhp.store', [$lhp->id, $temuan->id]), [
            'tlhp' => [['berkas' => [UploadedFile::fake()->create('temuan-a.pdf', 5, 'application/pdf')]]],
        ]);
        $berkasA = $lhp->berkasTlhp()->where('file_name', 'lhp-a.pdf')->firstOrFail();
        $berkasTemuan = $temuan->berkasTlhp()->firstOrFail();

        $isian = $this->isianFormEdit($lhp);
        $isian['hapus_berkas'] = [$berkasA->id, $berkasTemuan->id];
        $isian['tlhp'] = [['berkas' => [UploadedFile::fake()->create('lhp-c.pdf', 5, 'application/pdf')], 'keterangan' => 'baru']];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();

        $this->assertSame(['lhp-b.pdf', 'lhp-c.pdf'], $lhp->berkasTlhp()->pluck('file_name')->all());
        $this->assertSame(0, $temuan->berkasTlhp()->count());
        Storage::assertMissing($berkasA->file_path);
        Storage::assertMissing($berkasTemuan->file_path);
    }

    public function test_edit_lhp_menolak_id_temuan_atau_rekomendasi_milik_lhp_lain(): void
    {
        $lhp = $this->buatLhp();
        $lhpLain = $this->buatLhp();
        $temuanLain = $lhpLain->temuans()->with('rekomendasis')->firstOrFail();

        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['id'] = $temuanLain->id;
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasErrors('temuan.0.id');

        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['rekomendasi'][0]['id'] = $temuanLain->rekomendasis->first()->id;
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.id');

        $this->assertSame(1, $temuanLain->refresh()->rekomendasis()->where('uraian_rekomendasi', 'rekomendasi pertama')->count());
        $this->assertSame(2, $lhp->rekomendasis()->count());
    }

    public function test_edit_lhp_tanpa_temuan_ditolak_dan_data_tidak_terhapus(): void
    {
        $lhp = $this->buatLhp();
        $isian = $this->isianFormEdit($lhp);
        unset($isian['temuan']);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasErrors('temuan');

        $this->assertSame(1, $lhp->temuans()->count());
    }

    public function test_hapus_lhp_ikut_menghapus_rekomendasi(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.destroy', $lhp->id))
            ->assertRedirect(route('lhp-inspektorat.index'));

        $this->assertDatabaseMissing('lhp_inspektorats', ['id' => $lhp->id]);
        $this->assertDatabaseCount('lhp_inspektorat_rekomendasis', 0);
    }

    public function test_tambah_rekomendasi_pada_temuan_menghitung_ulang_jumlah(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans->first();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.rekomendasi.store', [$lhp->id, $temuan->id]), [
                'uraian_rekomendasi' => 'rekomendasi ketiga',
                'rekomendasi_id' => Rekomendasi::value('id'),
                'jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id'),
                'jenis_kerugian_id' => JenisKerugian::value('id'),
            ])
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));

        $lhp->refresh();
        $this->assertSame(3, $lhp->jumlah_rekomendasi);
        $this->assertSame(1, $lhp->jumlah_belum_ditindaklanjuti);
        $this->assertCount(3, $temuan->rekomendasis()->get());
    }

    public function test_tambah_temuan_kedua_tanpa_mengisi_ulang_data_lhp(): void
    {
        $lhp = $this->buatLhp();
        $payload = $this->payload();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.temuan.store', $lhp->id), [
                'judul_temuan' => 'Pajak belum disetor',
                'temuan_id' => Temuan::value('id'),
                'nilai_temuan' => '1.250.000',
                'uraian_ringkas_penyebab' => 'Bendahara lalai',
                'rekomendasi' => [$payload['rekomendasi'][0]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));

        $lhp->refresh();
        $this->assertSame(1, LhpInspektorat::count(), 'Temuan kedua masuk ke LHP yang sama, bukan LHP baru.');
        $this->assertSame(['Perjalanan Dinas Tidak Efektif', 'Pajak belum disetor'], $lhp->temuans->pluck('judul_temuan')->all());
        $this->assertSame('1250000.00', $lhp->temuans[1]->nilai_temuan);
        $this->assertSame(3, $lhp->jumlah_rekomendasi);
        $this->assertSame(2, $lhp->jumlah_selesai);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertOk()
            ->assertSeeInOrder(['Temuan 1', 'Perjalanan Dinas Tidak Efektif', 'Temuan 2', 'Pajak belum disetor', 'Tambah Temuan pada LHP ini']);
    }

    public function test_tambah_temuan_wajib_berisi_minimal_satu_rekomendasi(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.temuan.store', $lhp->id), [
                'judul_temuan' => 'Tanpa rekomendasi',
                'temuan_id' => Temuan::value('id'),
                'nilai_temuan' => 0,
                'uraian_ringkas_penyebab' => 'U',
            ])
            ->assertSessionHasErrors('rekomendasi');

        $this->assertSame(1, $lhp->temuans()->count());
    }

    public function test_ubah_temuan_dan_hapus_temuan_beserta_rekomendasinya(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans->first();
        $temuan->rekomendasis()->first()->update(['dokumen_path' => UploadedFile::fake()->create('bukti.pdf', 10)->store('lhp-dokumen')]);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.temuan.update', [$lhp->id, $temuan->id]), [
                'judul_temuan' => 'Judul diperbaiki',
                'temuan_id' => Temuan::value('id'),
                'nilai_temuan' => '750.000',
                'uraian_ringkas_penyebab' => 'Uraian diperbaiki',
            ])
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));
        $this->assertSame(['Judul diperbaiki', '750000.00'], [$temuan->refresh()->judul_temuan, $temuan->nilai_temuan]);

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.temuan.destroy', [$lhp->id, $temuan->id]))
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));

        $this->assertModelMissing($temuan);
        $this->assertDatabaseCount('lhp_inspektorat_rekomendasis', 0);
        $this->assertSame(0, $lhp->refresh()->jumlah_rekomendasi);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_temuan_lhp_lain_tidak_bisa_diubah_lewat_lhp_ini(): void
    {
        $lhp = $this->buatLhp();
        $lhpLain = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.temuan.destroy', [$lhp->id, $lhpLain->temuans->first()->id]))
            ->assertNotFound();
        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.rekomendasi.destroy', [$lhp->id, $lhpLain->rekomendasis->first()->id]))
            ->assertNotFound();
    }

    public function test_ajukan_ditolak_bila_ada_temuan_tanpa_rekomendasi(): void
    {
        $lhp = $this->buatLhp();
        $lhp->temuans()->create(['judul_temuan' => 'Temuan kosong', 'nilai_temuan' => 0]);

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.ajukan', $lhp->id))
            ->assertSessionHas('error');

        $this->assertSame('draft', $lhp->refresh()->status);
    }

    public function test_dokumen_bahan_tindak_lanjut_tersimpan_saat_tambah_dan_ubah_rekomendasi(): void
    {
        $lhp = $this->buatLhp();
        $isian = [
            'uraian_rekomendasi' => 'Setor pajak ke kas negara',
            'rekomendasi_id' => Rekomendasi::value('id'),
            'jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id'),
            'jenis_kerugian_id' => JenisKerugian::value('id'),
            'dokumen_bahan_tl' => 'Bukti setor pajak (SSP)',
        ];

        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.rekomendasi.store', [$lhp->id, $lhp->temuans->first()->id]), $isian);
        $baris = $lhp->rekomendasis()->where('uraian_rekomendasi', 'Setor pajak ke kas negara')->firstOrFail();
        $this->assertSame('Bukti setor pajak (SSP)', $baris->dokumen_bahan_tl);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.rekomendasi.update', [$lhp->id, $baris->id]), [...$isian, 'dokumen_bahan_tl' => 'SSP tervalidasi bank'])
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));
        $this->assertSame('SSP tervalidasi bank', $baris->refresh()->dokumen_bahan_tl);
    }

    public function test_hapus_rekomendasi_menghitung_ulang_jumlah(): void
    {
        $lhp = $this->buatLhp();
        $baris = $lhp->rekomendasis->first();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.rekomendasi.destroy', [$lhp->id, $baris->id]))
            ->assertRedirect(route('lhp-inspektorat.temuan', $lhp->id));

        $this->assertSame(1, $lhp->refresh()->jumlah_rekomendasi);
    }

    public function test_form_validasi_di_detail_meminta_konfirmasi(): void
    {
        $lhp = $this->buatLhp();
        $lhp->update(['status' => LhpInspektorat::STATUS_MENUNGGU_VALIDASI]);

        $this->actingAs($this->buatUser('Verifikator'))
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertSee('Setujui LHP ini?')
            ->assertSee('Tolak LHP ini untuk diperbaiki?');
    }

    public function test_pilihan_kode_temuan_dan_detail_memuat_deskripsi(): void
    {
        $lhp = $this->buatLhp();
        $kodeTemuan = $lhp->temuans->first()->temuan;
        $kodeTemuan->update(['deskripsi_jenis' => 'Deskripsi kode uji']);
        $lhp->opd->update(['kecamatan' => 'Long Apari']);
        $lhp->rekomendasis->first()->update(['dokumen_bahan_tl' => 'Bukti uji STS']);

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.create'))->assertSee($kodeTemuan->kode_lengkap.' - Deskripsi kode uji');
        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertSeeInOrder(['Long Apari', 'Deskripsi kode uji', 'Bukti uji STS']);
    }

    public function test_dashboard_menampilkan_jumlah_lhp_dan_temuan(): void
    {
        $lhp = $this->buatLhp();
        $lhp->temuans()->create(['judul_temuan' => 'Temuan kedua', 'nilai_temuan' => 0]);

        $this->actingAs($this->pengelola)->get(route('dashboard'))->assertSee('1 LHP')->assertSee('2 temuan');
    }

    public function test_form_tambah_lhp_memuat_isian_dokumen_bahan_tindak_lanjut(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertSee('[dokumen_bahan_tl]', false);
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->value('id'),
            'tahun_aktif' => 2023,
        ]);
    }

    public function test_halaman_validasi_menampilkan_pengajuan_tanpa_draft(): void
    {
        $this->buatLhp('menunggu_validasi');
        $draft = $this->buatLhp();
        $draft->update(['judul_laporan' => 'LHP Masih Draft']);

        $this->actingAs($this->buatUser('Verifikator'))
            ->get(route('validasi.index'))
            ->assertOk()
            ->assertSee('DAFTAR PENGAJUAN LAPORAN HASIL PEMERIKSAAN')
            ->assertSee('Testing Pengajuan')
            ->assertSee('Validasi LHP')
            ->assertDontSee('LHP Masih Draft');
    }

    public function test_pengelola_data_tidak_bisa_membuka_halaman_validasi(): void
    {
        $this->actingAs($this->pengelola)->get(route('validasi.index'))->assertForbidden();
    }

    public function test_daftar_lhp_dapat_difilter_per_tahun_atau_semua_tahun(): void
    {
        $lhp2023 = $this->buatLhp();
        $lhp2024 = $this->buatLhp();
        $lhp2024->update(['tahun_pemeriksaan' => 2024, 'judul_laporan' => 'LHP Tahun 2024']);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.index', ['tahun' => 2024]))
            ->assertOk()
            ->assertSee('LHP Tahun 2024')
            ->assertDontSee($lhp2023->judul_laporan);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.index', ['tahun' => 'semua']))
            ->assertOk()
            ->assertSee('LHP Tahun 2024')
            ->assertSee($lhp2023->judul_laporan)
            ->assertSee('Semua Tahun');
    }

    public function test_halaman_validasi_dapat_difilter_per_tahun_atau_semua_tahun(): void
    {
        $lhp2023 = $this->buatLhp('menunggu_validasi');
        $lhp2024 = $this->buatLhp('menunggu_validasi');
        $lhp2024->update(['tahun_pemeriksaan' => 2024, 'judul_laporan' => 'Pengajuan Tahun 2024']);
        $verifikator = $this->buatUser('Verifikator');

        $this->actingAs($verifikator)
            ->get(route('validasi.index', ['tahun' => 2024]))
            ->assertOk()
            ->assertSee('Pengajuan Tahun 2024')
            ->assertDontSee($lhp2023->judul_laporan);

        $this->actingAs($verifikator)
            ->get(route('validasi.index', ['tahun' => 'semua']))
            ->assertOk()
            ->assertSee('Pengajuan Tahun 2024')
            ->assertSee($lhp2023->judul_laporan)
            ->assertSee('Semua Tahun');
    }

    public function test_filter_tahun_menolak_tahun_di_luar_rentang_pada_daftar_dan_validasi(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.index', ['tahun' => 2101]))
            ->assertSessionHasErrors('tahun');

        $this->actingAs($this->buatUser('Verifikator'))
            ->get(route('validasi.index', ['tahun' => 2101]))
            ->assertSessionHasErrors('tahun');
    }

    public function test_validasi_ulang_memperbarui_pengajuan_terbaru(): void
    {
        $lhp = $this->buatLhp();
        $verifikator = $this->buatUser('Verifikator');

        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.ajukan', $lhp->id));
        $this->actingAs($verifikator)->post(route('lhp-inspektorat.validasi', $lhp->id), ['status' => 'tolak']);
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.ajukan', $lhp->id));
        $this->actingAs($verifikator)->post(route('lhp-inspektorat.validasi', $lhp->id), ['status' => 'setuju']);

        $this->assertSame(
            ['tolak', 'setuju'],
            $lhp->submissions()->orderBy('id')->pluck('validation_status')->all(),
        );
    }

    public function test_pengelola_dapat_menambah_tpgr_dengan_sisa_otomatis(): void
    {
        $rekomendasi = $this->buatLhp('setuju')->rekomendasis->first();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.tpgr.store', $rekomendasi->id), [
                'nama' => 'Budi',
                'nilai' => 600000,
                'ditarik' => 250000,
                'tgl_sts' => '2023-12-01',
                'sisa' => 999,
            ])
            ->assertRedirect(route('lhp-inspektorat.tpgr.index', $rekomendasi->id))
            ->assertSessionHas('success', 'Data TPGR Inspektorat berhasil ditambahkan!');

        $tpgr = $rekomendasi->tpgrs()->firstOrFail();
        $this->assertSame('350000.00', $tpgr->sisa);
        $this->assertSame($this->pengelola->id, $tpgr->created_by);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.tpgr.index', $rekomendasi->id))
            ->assertOk()
            ->assertSee('Detail Data TPGR')
            ->assertSee('Budi');
    }

    public function test_input_rupiah_berformat_titik_ribuan_disimpan_sebagai_angka(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'pagu_anggaran' => '1.500.000',
                'nilai_temuan' => '600.000,50',
            ])))
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $this->assertSame('1500000.00', $lhp->pagu_anggaran);
        $this->assertSame('600000.50', $lhp->temuans->first()->nilai_temuan);

        $rekomendasi = $lhp->rekomendasis->first();
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.tpgr.store', $rekomendasi->id), [
                'nama' => 'Budi',
                'nilai' => '1.250.000',
                'ditarik' => '250.000',
                'tgl_sts' => '2023-12-01',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('1000000.00', $rekomendasi->tpgrs()->firstOrFail()->sisa);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertSee('value="1.500.000"', false);
    }

    public function test_tpgr_ditarik_tidak_boleh_melebihi_nilai(): void
    {
        $rekomendasi = $this->buatLhp('setuju')->rekomendasis->first();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.tpgr.store', $rekomendasi->id), [
                'nama' => 'Budi',
                'nilai' => 100,
                'ditarik' => 200,
                'tgl_sts' => '2023-12-01',
            ])
            ->assertSessionHasErrors('ditarik');

        $this->assertDatabaseCount('lhp_inspektorat_tpgrs', 0);
    }

    public function test_pengelola_dapat_mengubah_dan_menghapus_tpgr(): void
    {
        $rekomendasi = $this->buatLhp('setuju')->rekomendasis->first();
        $tpgr = $rekomendasi->tpgrs()->create(['nama' => 'Budi', 'nilai' => 100, 'ditarik' => 0, 'sisa' => 100, 'tgl_sts' => '2023-12-01']);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.tpgr.update', [$rekomendasi->id, $tpgr->id]), [
                'nama' => 'Budi Santoso',
                'nilai' => 100,
                'ditarik' => 100,
                'tgl_sts' => '2023-12-02',
            ])
            ->assertRedirect(route('lhp-inspektorat.tpgr.index', $rekomendasi->id));

        $this->assertSame('Budi Santoso', $tpgr->refresh()->nama);
        $this->assertSame('0.00', $tpgr->sisa);

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.tpgr.destroy', [$rekomendasi->id, $tpgr->id]))
            ->assertRedirect(route('lhp-inspektorat.tpgr.index', $rekomendasi->id));

        $this->assertDatabaseMissing('lhp_inspektorat_tpgrs', ['id' => $tpgr->id]);
    }

    public function test_tpgr_milik_rekomendasi_lain_tidak_bisa_diubah(): void
    {
        $rekomendasis = $this->buatLhp('setuju')->rekomendasis;
        $tpgr = $rekomendasis[1]->tpgrs()->create(['nama' => 'Budi', 'nilai' => 100, 'ditarik' => 0, 'sisa' => 100, 'tgl_sts' => '2023-12-01']);

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.tpgr.destroy', [$rekomendasis[0]->id, $tpgr->id]))
            ->assertNotFound();
    }

    public function test_verifikator_hanya_bisa_melihat_tpgr(): void
    {
        $rekomendasi = $this->buatLhp('setuju')->rekomendasis->first();
        $verifikator = $this->buatUser('Verifikator');

        $this->actingAs($verifikator)->get(route('lhp-inspektorat.tpgr.index', $rekomendasi->id))->assertOk();
        $this->actingAs($verifikator)
            ->post(route('lhp-inspektorat.tpgr.store', $rekomendasi->id), ['nama' => 'X', 'nilai' => 1, 'ditarik' => 0, 'tgl_sts' => '2023-12-01'])
            ->assertForbidden();
    }

    public function test_pengelola_dapat_mengelola_rencana_aksi_lhp_setuju(): void
    {
        $lhp = $this->buatLhp('setuju');

        $temuan = $lhp->temuans->first();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.rencana-aksi.store', $lhp->id), ['keterangan' => 'Kembalikan kelebihan bayar'])
            ->assertSessionHasErrors('lhp_inspektorat_temuan_id');
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.rencana-aksi.store', $lhp->id), ['keterangan' => 'Kembalikan kelebihan bayar', 'lhp_inspektorat_temuan_id' => $temuan->id])
            ->assertRedirect(route('lhp-inspektorat.rencana-aksi.index', $lhp->id))
            ->assertSessionHas('success', 'Data Rencana Aksi berhasil ditambahkan!');

        $rencanaAksi = $temuan->rencanaAksi()->firstOrFail();
        $this->assertSame($lhp->id, $rencanaAksi->lhp_inspektorat_id);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.rencana-aksi.update', [$lhp->id, $rencanaAksi->id]), ['keterangan' => 'Revisi rencana'])
            ->assertRedirect(route('lhp-inspektorat.rencana-aksi.index', $lhp->id));
        $this->assertSame('Revisi rencana', $rencanaAksi->refresh()->keterangan);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.rencana-aksi.index', $lhp->id))
            ->assertOk()
            ->assertSee('Revisi rencana');

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.rencana-aksi.destroy', [$lhp->id, $rencanaAksi->id]))
            ->assertRedirect(route('lhp-inspektorat.rencana-aksi.index', $lhp->id));
        $this->assertDatabaseCount('lhp_inspektorat_rencana_aksi', 0);
    }

    public function test_rencana_aksi_hanya_untuk_lhp_setuju(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.rencana-aksi.index', $lhp->id))->assertForbidden();
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.rencana-aksi.store', $lhp->id), ['keterangan' => 'X'])
            ->assertForbidden();
    }

    public function test_verifikator_hanya_bisa_melihat_rencana_aksi(): void
    {
        $lhp = $this->buatLhp('setuju');
        $verifikator = $this->buatUser('Verifikator');

        $this->actingAs($verifikator)->get(route('lhp-inspektorat.rencana-aksi.index', $lhp->id))->assertOk();
        $this->actingAs($verifikator)
            ->post(route('lhp-inspektorat.rencana-aksi.store', $lhp->id), ['keterangan' => 'X'])
            ->assertForbidden();
    }

    public function test_jumlah_status_diabaikan_dari_input_dan_dihitung_dari_kategori(): void
    {
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
            'jumlah_selesai' => 99,
            'jumlah_belum_ditindaklanjuti' => 99,
        ])));

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $this->assertSame(1, $lhp->jumlah_selesai);
        $this->assertSame(0, $lhp->jumlah_belum_ditindaklanjuti);
    }

    public function test_ubah_kategori_rekomendasi_menghitung_ulang_jumlah_status(): void
    {
        $lhp = $this->buatLhp();
        $barisSelesai = $lhp->rekomendasis->first();

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.rekomendasi.update', [$lhp->id, $barisSelesai->id]), [
                'uraian_rekomendasi' => $barisSelesai->uraian_rekomendasi,
                'rekomendasi_id' => $barisSelesai->rekomendasi_id,
                'jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id'),
                'jenis_kerugian_id' => $barisSelesai->jenis_kerugian_id,
            ]);

        $lhp->refresh();
        $this->assertSame(0, $lhp->jumlah_selesai);
        $this->assertSame(1, $lhp->jumlah_belum_ditindaklanjuti);
        $this->assertSame(2, $lhp->jumlah_sisa);
    }

    public function test_baris_rekomendasi_dengan_index_tidak_berurutan_tersimpan_semua(): void
    {
        $payload = $this->payload();
        $payload['rekomendasi'] = [0 => $payload['rekomendasi'][0], 2 => $payload['rekomendasi'][1], 5 => $payload['rekomendasi'][0]];

        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload))->assertSessionHasNoErrors();

        $this->assertSame(3, LhpInspektorat::latest('id')->firstOrFail()->jumlah_rekomendasi);
    }

    public function test_isian_rekomendasi_tetap_ada_saat_validasi_gagal(): void
    {
        $this->actingAs($this->pengelola)
            ->from(route('lhp-inspektorat.create'))
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload(['nomor_lhp' => ''])))
            ->assertRedirect(route('lhp-inspektorat.create'))
            ->assertSessionHasErrors('nomor_lhp');

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertSee('rekomendasi pertama')
            ->assertSee('rekomendasi kedua');
    }

    public function test_lhp_tanpa_rekomendasi_tidak_bisa_diajukan(): void
    {
        $lhp = $this->buatLhp();
        $lhp->rekomendasis()->delete();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.ajukan', $lhp->id))
            ->assertRedirect(route('lhp-inspektorat.index'))
            ->assertSessionHas('error');

        $this->assertSame('draft', $lhp->refresh()->status);
        $this->assertDatabaseCount('lhp_submissions', 0);
    }

    public function test_hapus_rekomendasi_ikut_menghapus_file_dokumen(): void
    {
        Storage::fake('local');

        $payload = $this->payload();
        $payload['rekomendasi'][0]['dokumen'] = [UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')];
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload));

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $baris = $lhp->rekomendasis()->has('berkasDokumen')->firstOrFail();
        $path = $baris->berkasDokumen()->value('file_path');

        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.rekomendasi.destroy', [$lhp->id, $baris->id]));

        Storage::assertMissing($path);
        $this->assertDatabaseMissing('documents', ['file_path' => $path]);
    }

    public function test_upload_dokumen_ada_di_baris_penanggung_jawab_pada_form_tambah_dan_edit(): void
    {
        $lhp = $this->buatLhp();

        foreach ([route('lhp-inspektorat.create'), route('lhp-inspektorat.edit', $lhp->id)] as $alamat) {
            $this->actingAs($this->pengelola)
                ->get($alamat)
                ->assertOk()
                ->assertSee('+ Tambah file')
                ->assertSee('name="temuan[0][rekomendasi][0][penanggung_jawab][__PJ__][setoran][0][dokumen][0][berkas][]" multiple', false)
                ->assertSee('name="temuan[0][rekomendasi][0][penanggung_jawab][__PJ__][setoran][0][dokumen][0][keterangan]"', false)
                ->assertSee('name="temuan[__TEMUAN__][rekomendasi][0][penanggung_jawab][__PJ__][setoran][0][dokumen][0][berkas][]" multiple', false)
                ->assertSee('name="temuan[__TEMUAN__][rekomendasi][0][penanggung_jawab][__PJ__][setoran][0][nilai_selesai]"', false)
                ->assertDontSee('[rekomendasi][0][dokumen][]', false)
                ->assertDontSee('[rekomendasi][__INDEX__][dokumen][]', false);
        }

        // Halaman Kelola (form rekomendasi tersendiri) tetap memakai Upload dokumen rekomendasi.
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSee('+ Tambah file')
            ->assertSee('name="dokumen[]" multiple', false);
    }

    public function test_dokumen_penanggung_jawab_tersimpan_bertahan_saat_edit_dan_ikut_terhapus(): void
    {
        Storage::fake('local');

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'nilai_temuan' => '600.000',
                'penanggung_jawab' => [
                    ['nama' => 'Budi', 'nilai_temuan' => '400.000', 'dokumen' => [
                        ['berkas' => [UploadedFile::fake()->create('sts-budi.pdf', 5, 'application/pdf')], 'keterangan' => 'Bukti setor STS'],
                        ['berkas' => [UploadedFile::fake()->create('foto-budi.jpg', 5, 'image/jpeg')]],
                    ]],
                    ['nama' => 'Siti', 'nilai_temuan' => '200.000'],
                ],
            ])))
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $temuan = $lhp->temuans()->firstOrFail();
        $budi = $temuan->penanggungJawabs()->where('nama', 'Budi')->firstOrFail();
        $siti = $temuan->penanggungJawabs()->where('nama', 'Siti')->firstOrFail();
        $this->assertSame([['sts-budi.pdf', 'Bukti setor STS'], ['foto-budi.jpg', null]], $budi->berkasDokumen()->get()->map(fn ($dokumen) => [$dokumen->file_name, $dokumen->keterangan])->all());

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertSeeInOrder(['Penanggung Jawab (2)', 'Dokumen', 'Budi', 'sts-budi.pdf', 'Bukti setor STS', 'foto-budi.jpg', 'Siti']);
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertSee('name="temuan[0][rekomendasi][0][penanggung_jawab][0][id]" value="'.$budi->id.'"', false)
            ->assertSee('name="keterangan_berkas['.$budi->berkasDokumen()->value('id').']"', false);

        // Edit: Budi tetap (dokumen bertahan, satu dihapus, satu ditambah), Siti dibuang, Ani baru.
        $fotoBudi = $budi->berkasDokumen()->where('file_name', 'foto-budi.jpg')->firstOrFail();
        $isian = $this->isianFormEdit($lhp);
        $stsBudi = $budi->berkasDokumen()->where('file_name', 'sts-budi.pdf')->firstOrFail();
        $isian['hapus_berkas'] = [$fotoBudi->id];
        $isian['keterangan_berkas'] = [$stsBudi->id => 'STS tahap 1'];
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [
            ['id' => $budi->id, 'nama' => 'Budi Santoso', 'nilai_temuan' => '400.000', 'dokumen' => [
                ['berkas' => [UploadedFile::fake()->create('sts-2.pdf', 5, 'application/pdf')], 'keterangan' => 'STS tahap 2'],
            ]],
            ['nama' => 'Ani', 'nilai_temuan' => '200.000'],
        ];
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();

        $this->assertSame('Budi Santoso', $budi->refresh()->nama);
        $this->assertSame(['STS tahap 1', 'STS tahap 2'], $budi->berkasDokumen()->pluck('keterangan')->all());
        $this->assertSame(['sts-budi.pdf', 'sts-2.pdf'], $budi->berkasDokumen()->pluck('file_name')->all());
        Storage::assertMissing($fotoBudi->file_path);
        $this->assertModelMissing($siti);
        $this->assertSame(['Budi Santoso', 'Ani'], $temuan->penanggungJawabs()->pluck('nama')->all());

        $berkasTersisa = $budi->berkasDokumen()->pluck('file_path')->all();
        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.destroy', $lhp->id));
        $this->assertDatabaseCount('lhp_inspektorat_penanggung_jawabs', 0);
        $this->assertDatabaseMissing('documents', ['document_type' => Document::JENIS_PENANGGUNG_JAWAB]);
        foreach ($berkasTersisa as $path) {
            Storage::assertMissing($path);
        }
    }

    public function test_keterangan_dokumen_penanggung_jawab_tanpa_file_ditolak(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload([
                'nilai_temuan' => '600.000',
                'penanggung_jawab' => [['nama' => 'Budi', 'nilai_temuan' => '600.000', 'dokumen' => [['keterangan' => 'Tanpa file']]]],
            ])))
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.penanggung_jawab.0.dokumen.0.berkas');
        $this->assertDatabaseCount('lhp_inspektorats', 0);
    }

    public function test_id_penanggung_jawab_milik_lhp_lain_ditolak_saat_edit(): void
    {
        $lhpLain = $this->buatLhp();
        $orangLain = $this->buatPenanggungJawab($lhpLain->temuans->first(), ['nama' => 'Orang Lain', 'nilai_temuan' => 600000]);
        $lhp = $this->buatLhp();

        $isian = $this->isianFormEdit($lhp);
        $isian['temuan'][0]['rekomendasi'][0]['penanggung_jawab'] = [['id' => $orangLain->id, 'nama' => 'Dibajak', 'nilai_temuan' => '600.000']];

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasErrors('temuan.0.rekomendasi.0.penanggung_jawab.0.id');
        $this->assertSame('Orang Lain', $orangLain->refresh()->nama);
    }

    public function test_dokumen_rekomendasi_bisa_ditambah_banyak_dan_dihapus_lewat_kelola_maupun_edit(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();
        $baris = $lhp->rekomendasis()->firstOrFail();
        $isianRekomendasi = $baris->only(['uraian_rekomendasi', 'rekomendasi_id', 'jenis_status_id', 'jenis_kerugian_id']);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.rekomendasi.update', [$lhp->id, $baris->id]), [...$isianRekomendasi, 'dokumen' => [
                UploadedFile::fake()->create('a.pdf', 5, 'application/pdf'),
                UploadedFile::fake()->create('b.pdf', 5, 'application/pdf'),
            ]])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.rekomendasi.update', [$lhp->id, $baris->id]), [...$isianRekomendasi, 'dokumen' => [UploadedFile::fake()->create('c.pdf', 5, 'application/pdf')]])
            ->assertSessionHasNoErrors();
        $this->assertSame(['a.pdf', 'b.pdf', 'c.pdf'], $baris->berkasDokumen()->pluck('file_name')->all());

        $berkasA = $baris->berkasDokumen()->firstOrFail();
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSee(route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkasA->id]));
        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkasA->id]));
        Storage::assertMissing($berkasA->file_path);

        $berkasB = $baris->berkasDokumen()->firstOrFail();
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertDontSee('name="temuan[0][rekomendasi][0][dokumen][]"', false)
            ->assertSee('Dokumen rekomendasi tersimpan:')
            ->assertSee('name="hapus_berkas[]" value="'.$berkasB->id.'"', false);

        $isian = $this->isianFormEdit($lhp);
        $isian['hapus_berkas'] = [$berkasB->id];
        $isian['temuan'][0]['rekomendasi'][0]['dokumen'] = [UploadedFile::fake()->create('d.pdf', 5, 'application/pdf')];
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $isian)
            ->assertSessionHasNoErrors();

        $this->assertSame(['c.pdf', 'd.pdf'], $baris->berkasDokumen()->pluck('file_name')->all());
        Storage::assertMissing($berkasB->file_path);
    }

    public function test_perintah_hitung_ulang_rekap_memperbaiki_data_lama(): void
    {
        $lhp = $this->buatLhp();
        $lhp->update(['jumlah_selesai' => 9, 'jumlah_sisa' => 9, 'jumlah_rekomendasi' => 9]);

        $this->artisan('lhp:hitung-ulang-rekap')
            ->expectsOutput('Rekap 1 LHP Inspektorat berhasil dihitung ulang.')
            ->assertSuccessful();

        $lhp->refresh();
        $this->assertSame(2, $lhp->jumlah_rekomendasi);
        $this->assertSame(1, $lhp->jumlah_selesai);
        $this->assertSame(1, $lhp->jumlah_sisa);
    }

    public function test_kode_temuan_dan_rekomendasi_nonaktif_disembunyikan_dari_form_tambah(): void
    {
        Temuan::create(['kode_kelompok' => '9', 'deskripsi_kelompok' => 'X', 'kode_sub_kelompok' => '99', 'deskripsi_sub_kelompok' => 'X', 'kode_jenis' => '99', 'deskripsi_jenis' => 'X', 'is_active' => false]);
        Rekomendasi::create(['kode_rekomendasi' => '99', 'uraian' => 'Rekomendasi Usang', 'is_active' => false]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertOk()
            ->assertDontSee('9.99.99')
            ->assertDontSee('Rekomendasi Usang');
    }

    public function test_master_nonaktif_disembunyikan_dari_form_kecuali_sudah_dipakai(): void
    {
        $lhp = $this->buatLhp();
        Opd::whereKey($lhp->opd_id)->update(['is_active' => false]);
        $opdNonaktifLain = Opd::create(['kode' => '9.99', 'nama' => 'OPD NONAKTIF LAIN', 'is_active' => false]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertDontSee($opdNonaktifLain->kode_nama)
            ->assertDontSee(Opd::find($lhp->opd_id)->kode_nama);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertSee(Opd::find($lhp->opd_id)->kode_nama)
            ->assertDontSee($opdNonaktifLain->kode_nama);
    }

    public function test_detail_lhp_dapat_dilihat(): void
    {
        $lhp = $this->buatLhp('setuju');

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertOk()
            ->assertSee('Detail LHP Inspektorat')
            ->assertSee($lhp->judul_laporan)
            ->assertSee('rekomendasi pertama');
    }

    public function test_halaman_kelola_rekomendasi_menampilkan_pesan_dokumen_ditolak(): void
    {
        Storage::fake('local');
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->from(route('lhp-inspektorat.temuan', $lhp->id))
            ->followingRedirects()
            ->post(route('lhp-inspektorat.rekomendasi.store', [$lhp->id, $lhp->temuans->first()->id]), [
                '_form' => 'rekomendasi-baru-'.$lhp->temuans->first()->id,
                'uraian_rekomendasi' => 'rekomendasi berkas salah',
                'rekomendasi_id' => Rekomendasi::value('id'),
                'jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id'),
                'jenis_kerugian_id' => JenisKerugian::value('id'),
                'dokumen' => [UploadedFile::fake()->create('catatan.txt', 1, 'text/plain')],
            ])
            ->assertOk()
            ->assertSee('Periksa kembali isian berikut')
            ->assertSee('dokumen')
            ->assertSee('rekomendasi berkas salah');

        $this->assertSame(2, $lhp->refresh()->rekomendasis()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_input_dokumen_menampilkan_tipe_dan_batas_ukuran(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSee('data-maks-kb="'.LhpInspektoratRekomendasi::batasDokumenKb().'"', false)
            ->assertSee('accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"', false)
            ->assertSee('maks '.LhpInspektoratRekomendasi::batasDokumenTeks());

        $this->assertLessThanOrEqual(LhpInspektoratRekomendasi::BATAS_DOKUMEN_KB, LhpInspektoratRekomendasi::batasDokumenKb());
    }

    /**
     * Ukuran kiriman (byte) yang pasti melebihi post_max_size PHP yang sedang berlaku.
     */
    private function melebihiBatasKiriman(): int
    {
        $batas = ini_parse_quantity((string) ini_get('post_max_size'));

        if ($batas <= 0) {
            $this->markTestSkipped('post_max_size tidak dibatasi pada PHP ini.');
        }

        return $batas + 1024 * 1024;
    }

    public function test_kiriman_melebihi_batas_server_kembali_dengan_pesan_bukan_halaman_error(): void
    {
        $lhp = $this->buatLhp();
        $halaman = route('lhp-inspektorat.temuan', $lhp->id);

        $this->actingAs($this->pengelola)
            ->call('POST', route('lhp-inspektorat.temuan.store', $lhp->id), [], [], [], [
                'CONTENT_LENGTH' => $this->melebihiBatasKiriman(),
                'HTTP_REFERER' => $halaman,
            ])
            ->assertRedirect($halaman.'?kiriman=terlalu-besar');

        $this->actingAs($this->pengelola)
            ->get($halaman.'?kiriman=terlalu-besar')
            ->assertOk()
            ->assertSee(LhpInspektoratRekomendasi::pesanKirimanTerlaluBesar());
    }

    public function test_kiriman_terlalu_besar_tidak_mengalihkan_ke_situs_lain(): void
    {
        $lhp = $this->buatLhp();

        $this->actingAs($this->pengelola)
            ->call('POST', route('lhp-inspektorat.temuan.store', $lhp->id), [], [], [], [
                'CONTENT_LENGTH' => $this->melebihiBatasKiriman(),
                'HTTP_REFERER' => 'https://situs-lain.test/jebakan',
            ])
            ->assertRedirect(url('/dashboard').'?kiriman=terlalu-besar');
    }

    public function test_rekap_jumlah_dan_nominal_dicatat_per_temuan_dan_dijumlahkan_ke_lhp(): void
    {
        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.create'))
            ->assertDontSee('name="temuan[0][nilai_selesai]"', false)
            ->assertDontSee('name="temuan[0][nilai_dalam_proses]"', false)
            ->assertDontSee('name="temuan[0][nilai_belum_ditindaklanjuti]"', false)
            ->assertSeeInOrder(['Akumulasi Temuan', 'Jumlah Tidak Dapat Ditindak Lanjuti dengan alasan yang Sah']);

        $payload = $this->payload([
            'nilai_selesai' => '2.500.000',
            'nilai_dalam_proses' => '750.000',
            'nilai_belum_ditindaklanjuti' => '',
        ]);
        $temuanKedua = [
            'judul_temuan' => 'Pajak belum disetor',
            'temuan_id' => Temuan::value('id'),
            'nilai_temuan' => '1.000.000',
            'uraian_ringkas_penyebab' => 'Bendahara lalai',
            'nilai_belum_ditindaklanjuti' => '1.000.000',
            'rekomendasi' => [[
                ...$payload['rekomendasi'][0],
                'jenis_status_id' => JenisStatus::where('kode_status', 'B')->value('id'),
            ]],
        ];

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($payload, [$temuanKedua]))
            ->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        [$pertama, $kedua] = $lhp->temuans->all();

        $this->assertSame([2, 1, 1, 0, 0, 1], [$pertama->jumlah_rekomendasi, $pertama->jumlah_selesai, $pertama->jumlah_dalam_proses, $pertama->jumlah_belum_ditindaklanjuti, $pertama->jumlah_tidak_dapat_ditindaklanjuti, $pertama->jumlah_sisa]);
        $this->assertSame([1, 0, 0, 1, 0, 1], [$kedua->jumlah_rekomendasi, $kedua->jumlah_selesai, $kedua->jumlah_dalam_proses, $kedua->jumlah_belum_ditindaklanjuti, $kedua->jumlah_tidak_dapat_ditindaklanjuti, $kedua->jumlah_sisa]);
        $this->assertSame(['2500000.00', '750000.00', '0.00'], [$pertama->nilai_selesai, $pertama->nilai_dalam_proses, $pertama->nilai_belum_ditindaklanjuti]);
        $this->assertSame('1000000.00', $kedua->nilai_belum_ditindaklanjuti);

        $this->assertSame([3, 1, 1, 1, 2], [$lhp->jumlah_rekomendasi, $lhp->jumlah_selesai, $lhp->jumlah_dalam_proses, $lhp->jumlah_belum_ditindaklanjuti, $lhp->jumlah_sisa]);
        $this->assertSame(['2500000.00', '750000.00', '1000000.00'], [$lhp->nilai_selesai, $lhp->nilai_dalam_proses, $lhp->nilai_belum_ditindaklanjuti]);

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.temuan.update', [$lhp->id, $pertama->id]), [
                'judul_temuan' => $pertama->judul_temuan,
                'temuan_id' => $pertama->temuan_id,
                'nilai_temuan' => '600.000',
                'uraian_ringkas_penyebab' => $pertama->uraian_ringkas_penyebab,
                'nilai_selesai' => '3.000.000',
                'nilai_dalam_proses' => '',
                'nilai_belum_ditindaklanjuti' => '0',
            ])
            ->assertSessionHasNoErrors();

        $lhp->refresh();
        $this->assertSame('0.00', $pertama->refresh()->nilai_dalam_proses);
        $this->assertSame(['3000000.00', '0.00', '1000000.00'], [$lhp->nilai_selesai, $lhp->nilai_dalam_proses, $lhp->nilai_belum_ditindaklanjuti]);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertSee('Akumulasi Temuan')
            ->assertDontSee('name="temuan[0][nilai_selesai]"', false)
            ->assertSee('data-nominal-tersimpan=\'{"nilai_selesai":3000000,"nilai_dalam_proses":0,"nilai_belum_ditindaklanjuti":0}\'', false)
            ->assertDontSee('name="nilai_selesai"', false);

        // Form Edit tanpa isian nominal tidak mengubah nominal temuan yang tidak memiliki penanggung jawab.
        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.update', $lhp->id), $this->isianFormEdit($lhp))
            ->assertSessionHasNoErrors();
        $this->assertSame('3000000.00', $pertama->refresh()->nilai_selesai);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.temuan', $lhp->id))
            ->assertSee('value="3.000.000"', false)
            ->assertSee('name="nilai_belum_ditindaklanjuti"', false);

        $this->actingAs($this->pengelola)
            ->get(route('lhp-inspektorat.show', $lhp->id))
            ->assertSeeInOrder(['Total Jumlah Nominal Selesai', 'Rp 3.000.000', 'Temuan 1', 'Jumlah Nominal Selesai', 'Rp 3.000.000', 'Temuan 2', 'Jumlah Nominal Belum Ditindaklanjuti', 'Rp 1.000.000']);
    }

    public function test_nominal_tindak_lanjut_tidak_boleh_negatif(): void
    {
        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.store'), $this->bentukTambahLhp($this->payload(['nilai_selesai' => '-5000'])))
            ->assertSessionHasErrors('temuan.0.nilai_selesai');

        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->put(route('lhp-inspektorat.temuan.update', [$lhp->id, $temuan->id]), [
                ...$temuan->only(['judul_temuan', 'temuan_id', 'nilai_temuan', 'uraian_ringkas_penyebab']),
                'nilai_dalam_proses' => '-1',
            ])
            ->assertSessionHasErrors('nilai_dalam_proses');
    }

    public function test_edit_dari_halaman_kedaluwarsa_ditolak_dan_temuan_baru_tidak_terhapus(): void
    {
        $lhp = $this->buatLhp();
        $versi = $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.edit', $lhp->id))->assertSee('name="_versi"', false)->viewData('versi');
        $isian = [...$this->isianFormEdit($lhp), '_versi' => $versi];

        $this->post(route('lhp-inspektorat.temuan.store', $lhp->id), Arr::only($this->payload(['judul_temuan' => 'Dari tab lain']), ['judul_temuan', 'temuan_id', 'nilai_temuan', 'uraian_ringkas_penyebab', 'rekomendasi']))
            ->assertSessionHasNoErrors();

        $this->put(route('lhp-inspektorat.update', $lhp->id), $isian)->assertSessionHasErrors('_versi');
        $this->assertSame(2, $lhp->temuans()->count());

        $versi = $this->get(route('lhp-inspektorat.edit', $lhp->id))->viewData('versi');
        $this->put(route('lhp-inspektorat.update', $lhp->id), [...$this->isianFormEdit($lhp->fresh()), '_versi' => $versi])->assertSessionHasNoErrors();
    }

    public function test_sen_tampil_utuh_di_form_edit_dan_kelola(): void
    {
        $lhp = $this->buatLhp();
        $lhp->update(['pagu_anggaran' => 1500000.5]);
        $lhp->temuans()->firstOrFail()->update(['nilai_temuan' => 148705200.96]);

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.edit', $lhp->id))
            ->assertSee('value="1.500.000,50"', false)
            ->assertSee('value="148.705.200,96"', false);
        $this->get(route('lhp-inspektorat.temuan', $lhp->id))->assertSee('value="148.705.200,96"', false);
    }

    public function test_ubah_jenis_rekomendasi_di_kelola_menghitung_ulang_nominal_dan_total_tak_cocok_tidak_bisa_diajukan(): void
    {
        $lhp = $this->buatLhp();
        $temuan = $lhp->temuans()->firstOrFail();
        [$pertama, $kedua] = $temuan->rekomendasis()->get();
        foreach ([[$pertama, 400000], [$kedua, 200000]] as [$rekomendasi, $nilai]) {
            $rekomendasi->penanggungJawabs()->create(['nama' => 'Budi', 'nilai_temuan' => $nilai, 'nilai_selesai' => 0, 'nilai_belum' => $nilai, 'lhp_inspektorat_temuan_id' => $temuan->id]);
        }

        $this->actingAs($this->pengelola)->put(route('lhp-inspektorat.rekomendasi.update', [$lhp->id, $kedua->id]), [
            ...$kedua->only(['uraian_rekomendasi', 'rekomendasi_id', 'jenis_status_id', 'jenis_kerugian_id']), 'jenis_rekomendasi' => 'administrasi',
        ])->assertSessionHasNoErrors();
        $this->assertSame('400000.00', $temuan->refresh()->nilai_belum_ditindaklanjuti);
        $this->assertSame('400000.00', $lhp->refresh()->nilai_belum_ditindaklanjuti);

        $this->post(route('lhp-inspektorat.ajukan', $lhp->id))->assertSessionHas('error');
        $this->assertSame('draft', $lhp->refresh()->status);

        $temuan->update(['nilai_temuan' => 400000]);
        $this->post(route('lhp-inspektorat.ajukan', $lhp->id))->assertSessionHas('success');
    }
}
