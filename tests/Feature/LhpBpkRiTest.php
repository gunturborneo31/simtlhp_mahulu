<?php

namespace Tests\Feature;

use App\Models\LhpBpkRi;
use App\Models\LhpBpkRiLhp;
use App\Models\Opd;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('value="1.250.000"', false);
    }

    public function test_simpan_ulang_sub_objek_memperbarui_dan_menghapus_baris(): void
    {
        $lhp = $this->buatSt()->lhps()->firstOrFail();
        $dipertahankan = $lhp->subObjeks()->create(['nama_sub_objek' => 'Lama']);
        $temuanDibuang = $dipertahankan->temuans()->create(['judul_temuan' => 'Dibuang', 'nilai_temuan' => 1, 'paket_pekerjaan' => 'X']);
        $dihapus = $lhp->subObjeks()->create(['nama_sub_objek' => 'Dihapus']);

        $this->actingAs($this->pengelola)->put(route('lhp-bpk-ri.sub-objek.simpan', $lhp->id), [
            'sub_objek' => [
                ['id' => $dipertahankan->id, 'nama_sub_objek' => 'Lama Direvisi'],
            ],
        ]);

        $this->assertSame('Lama Direvisi', $dipertahankan->refresh()->nama_sub_objek);
        $this->assertDatabaseMissing('lhp_bpk_ri_sub_objeks', ['id' => $dihapus->id]);
        $this->assertDatabaseMissing('lhp_bpk_ri_sub_objek_temuans', ['id' => $temuanDibuang->id]);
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
}
