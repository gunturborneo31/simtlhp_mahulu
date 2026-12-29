<?php

namespace Tests\Feature;

use App\Models\BidangWilayahKerja;
use App\Models\Document;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratPenanggungJawab;
use App\Models\LhpInspektoratPenanggungJawabSetoran;
use App\Models\Opd;
use App\Models\Rekomendasi;
use App\Models\Role;
use App\Models\Temuan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Setoran susulan: setelah LHP disetujui, pengelola menambah riwayat Nilai Selesai/Setoran beserta dokumennya
 * dan verifikator hanya memverifikasi setoran baru itu.
 */
class LhpInspektoratSetoranSusulanTest extends TestCase
{
    use RefreshDatabase;

    private User $pengelola;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        Temuan::create([
            'kode_kelompok' => '1',
            'deskripsi_kelompok' => 'Temuan Kerugian Negara',
            'kode_sub_kelompok' => '01',
            'deskripsi_sub_kelompok' => 'Belanja fiktif',
            'kode_jenis' => '01',
            'deskripsi_jenis' => 'Kerugian negara/daerah',
        ]);

        $this->pengelola = $this->buatUser('Pengelola Data');
        $this->verifikator = $this->buatUser('Verifikator');
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->value('id'),
            'tahun_aktif' => 2023,
        ]);
    }

    /**
     * LHP berisi satu temuan Rp 1.000.000 dengan satu penanggung jawab yang sudah menyetor Rp 400.000.
     */
    private function buatLhpDenganPenanggungJawab(string $status = LhpInspektorat::STATUS_SETUJU): LhpInspektorat
    {
        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.store'), [
            'nomor_lhp' => '700/LHP/01',
            'tanggal_lhp' => '2023-11-25',
            'judul_laporan' => 'Pemeriksaan Dinas',
            'tahun_pemeriksaan' => 2023,
            'pagu_anggaran' => 1000000,
            'tahun_anggaran_diawasi' => 2023,
            'bidang_wilayah_kerja_id' => BidangWilayahKerja::value('id'),
            'jenis_pengawasan_id' => JenisPengawasan::value('id'),
            'jumlah_laporan' => 1,
            'opd_id' => Opd::value('id'),
            'nomor_st' => '090/001/2023',
            'tanggal_st' => '2023-09-17',
            'temuan' => [[
                'judul_temuan' => 'Kelebihan bayar',
                'temuan_id' => Temuan::value('id'),
                'nilai_temuan' => '1.000.000',
                'uraian_ringkas_penyebab' => 'Kurang cermat',
                'rekomendasi' => [[
                    'uraian_rekomendasi' => 'Setor ke kas daerah',
                    'jenis_rekomendasi' => 'uang',
                    'rekomendasi_id' => Rekomendasi::value('id'),
                    'jenis_status_id' => JenisStatus::where('kode_status', 'DP')->value('id'),
                    'jenis_kerugian_id' => JenisKerugian::value('id'),
                    'penanggung_jawab' => [[
                        'nama' => 'Budi',
                        'nilai_temuan' => '1.000.000',
                        'setoran_dikirim' => '1',
                        'setoran' => [['nilai_selesai' => '400.000']],
                    ]],
                ]],
            ]],
        ])->assertSessionHasNoErrors();

        $lhp = LhpInspektorat::latest('id')->firstOrFail();
        $lhp->update(['status' => $status]);

        return $lhp->refresh();
    }

    private function penanggungJawab(LhpInspektorat $lhp): LhpInspektoratPenanggungJawab
    {
        return LhpInspektoratPenanggungJawab::whereIn('lhp_inspektorat_temuan_id', $lhp->temuans()->select('id'))->firstOrFail();
    }

    private function ajukanSetoran(LhpInspektorat $lhp, LhpInspektoratPenanggungJawab $penanggungJawab, string $nilai = '250.000'): TestResponse
    {
        return $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.setoran.store', [$lhp->id, $penanggungJawab->id]), [
            'nilai_selesai' => $nilai,
            'dokumen' => [['berkas' => [UploadedFile::fake()->create('sts.pdf', 50, 'application/pdf')], 'keterangan' => 'STS kedua']],
        ]);
    }

    public function test_pengelola_mengajukan_setoran_susulan_yang_belum_dihitung_sebelum_diverifikasi(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.setoran.index', $lhp->id))
            ->assertOk()
            ->assertSee('Setoran Susulan')
            ->assertSee('Disetujui bersama LHP')
            ->assertSee('+ Tambah Setoran untuk Budi');

        $this->ajukanSetoran($lhp, $penanggungJawab)->assertSessionHasNoErrors()->assertSessionHas('success');

        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();
        $this->assertSame(LhpInspektoratPenanggungJawabSetoran::STATUS_MENUNGGU_VALIDASI, $setoran->status_validasi);
        $this->assertSame('250000.00', $setoran->nilai_selesai);
        $this->assertSame($this->pengelola->id, $setoran->diajukan_oleh);
        $this->assertSame(['STS kedua'], $setoran->berkasDokumen->pluck('keterangan')->all());
        $this->assertSame(Document::JENIS_PENANGGUNG_JAWAB, $setoran->berkasDokumen->first()->document_type);

        $penanggungJawab->refresh();
        $this->assertSame('400000.00', $penanggungJawab->nilai_selesai);
        $this->assertSame('600000.00', $penanggungJawab->nilai_belum);
        $this->assertSame(LhpInspektorat::STATUS_SETUJU, $lhp->refresh()->status);

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.index', ['tahun' => 'semua']))
            ->assertSee('1 setoran menunggu verifikasi');
    }

    public function test_verifikator_menyetujui_setoran_susulan_lalu_nilai_dan_rekap_diperbarui(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);
        $this->ajukanSetoran($lhp, $penanggungJawab);
        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();

        $this->actingAs($this->verifikator)->get(route('validasi.index', ['tahun' => 'semua']))
            ->assertSee('Setoran susulan menunggu verifikasi')
            ->assertSee('Verifikasi 1 setoran');
        $this->actingAs($this->verifikator)->get(route('lhp-inspektorat.setoran.index', $lhp->id))
            ->assertOk()
            ->assertSee(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]))
            ->assertDontSee('+ Tambah Setoran untuk Budi');

        $this->actingAs($this->verifikator)
            ->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'setuju'])
            ->assertSessionHasNoErrors();

        $setoran->refresh();
        $this->assertSame(LhpInspektoratPenanggungJawabSetoran::STATUS_SETUJU, $setoran->status_validasi);
        $this->assertSame($this->verifikator->id, $setoran->divalidasi_oleh);

        $penanggungJawab->refresh();
        $this->assertSame('650000.00', $penanggungJawab->nilai_selesai);
        $this->assertSame('350000.00', $penanggungJawab->nilai_belum);

        $temuan = $lhp->temuans()->firstOrFail();
        $this->assertSame('650000.00', $temuan->nilai_dalam_proses);
        $this->assertSame('350000.00', $temuan->nilai_belum_ditindaklanjuti);
        $this->assertSame(650000.0, (float) $lhp->refresh()->nilai_dalam_proses);
    }

    public function test_peringatan_bila_kategori_tidak_sejalan_dengan_setoran(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);
        $rekomendasi = $lhp->rekomendasis()->firstOrFail();
        $kategori = fn (string $kode) => $rekomendasi->update(['jenis_status_id' => JenisStatus::where('kode_status', $kode)->value('id')]);

        $this->assertNull($rekomendasi->fresh()->peringatanKategori());
        $kategori('S');
        $this->assertStringContainsString('masih ada sisa Rp 600.000', $rekomendasi->fresh()->peringatanKategori());
        $kategori('B');
        $this->assertStringContainsString('Sudah ada setoran Rp 400.000', $rekomendasi->fresh()->peringatanKategori());
        $kategori('DP');

        $this->ajukanSetoran($lhp, $penanggungJawab, '600.000');
        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();
        $this->actingAs($this->verifikator)->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'setuju']);

        $pesan = 'Setoran sudah lunas, tetapi Kategori masih DP';
        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.setoran.index', $lhp->id))->assertSee($pesan);
        $this->get(route('lhp-inspektorat.show', $lhp->id))->assertSee($pesan);

        $lhp->update(['status' => LhpInspektorat::STATUS_DRAFT]);
        $this->get(route('lhp-inspektorat.edit', $lhp->id))->assertOk()->assertSee($pesan);
        $this->get(route('lhp-inspektorat.temuan', $lhp->id))->assertOk()->assertSee($pesan);
    }

    public function test_kategori_menjadi_selesai_saat_verifikator_menyetujui_setoran_yang_melunasi(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $this->ajukanSetoran($lhp, $penanggungJawab = $this->penanggungJawab($lhp), '600.000');
        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();

        $this->actingAs($this->verifikator)->get(route('lhp-inspektorat.setoran.index', $lhp->id))->assertSee('name="ubah_kategori"', false);
        $this->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'setuju', 'ubah_kategori' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame('S', $lhp->rekomendasis()->firstOrFail()->jenisStatus->kode_status);
        $this->assertSame([1, 0], [(int) $lhp->refresh()->jumlah_selesai, (int) $lhp->jumlah_dalam_proses]);
        $this->assertSame(LhpInspektorat::STATUS_SETUJU, $lhp->status);
    }

    public function test_kategori_tidak_berubah_bila_setoran_belum_lunas_atau_ditolak(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);
        $kirim = function (string $nilai, array $isian) use ($lhp, $penanggungJawab): void {
            $this->ajukanSetoran($lhp, $penanggungJawab->refresh(), $nilai);
            $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();
            $this->actingAs($this->verifikator)->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), [...$isian, 'ubah_kategori' => '1'])
                ->assertSessionHasNoErrors();
            $this->assertSame('DP', $lhp->rekomendasis()->firstOrFail()->jenisStatus->kode_status);
        };

        $kirim('600.000', ['status' => 'tolak', 'keterangan_validasi' => 'Bukti salah']);
        $kirim('250.000', ['status' => 'setuju']);
    }

    public function test_verifikator_menyesuaikan_kategori_yang_tertinggal_dari_setoran(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $rekomendasi = $lhp->rekomendasis()->firstOrFail();
        $url = route('lhp-inspektorat.setoran.kategori', [$lhp->id, $rekomendasi->id]);
        $this->ajukanSetoran($lhp, $penanggungJawab = $this->penanggungJawab($lhp), '600.000');
        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();
        $this->actingAs($this->verifikator)->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'setuju']);
        $this->assertSame('DP', $rekomendasi->fresh()->jenisStatus->kode_status);

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.setoran.index', $lhp->id))->assertDontSee($url, false);
        $this->post($url)->assertForbidden();

        $this->actingAs($this->verifikator)->get(route('lhp-inspektorat.setoran.index', $lhp->id))->assertSee('Ubah Kategori menjadi S');
        $this->post($url)->assertSessionHas('success', 'Kategori rekomendasi diubah menjadi S.');
        $this->assertSame('S', $rekomendasi->fresh()->jenisStatus->kode_status);
        $this->assertSame(1, (int) $lhp->refresh()->jumlah_selesai);
        $this->get(route('lhp-inspektorat.setoran.index', $lhp->id))->assertDontSee('Ubah Kategori menjadi');
    }

    public function test_verifikator_menolak_setoran_wajib_keterangan_dan_nilai_tidak_berubah(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);
        $this->ajukanSetoran($lhp, $penanggungJawab);
        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();

        $this->actingAs($this->verifikator)
            ->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'tolak'])
            ->assertSessionHasErrors('keterangan_validasi', null, 'validasi_'.$setoran->id);

        $this->actingAs($this->verifikator)
            ->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'tolak', 'keterangan_validasi' => 'Bukti tidak terbaca'])
            ->assertSessionHasNoErrors();

        $this->assertSame(LhpInspektoratPenanggungJawabSetoran::STATUS_TOLAK, $setoran->refresh()->status_validasi);
        $this->assertSame('400000.00', $penanggungJawab->refresh()->nilai_selesai);

        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.setoran.index', $lhp->id))
            ->assertSee('Ditolak')
            ->assertSee('Bukti tidak terbaca');

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.setoran.destroy', [$lhp->id, $setoran->id]))
            ->assertSessionHas('success');
        $this->assertModelMissing($setoran);
    }

    public function test_setoran_susulan_tidak_boleh_melebihi_sisa_termasuk_yang_menunggu(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);

        $this->ajukanSetoran($lhp, $penanggungJawab, '500.000')->assertSessionHasNoErrors();
        $this->ajukanSetoran($lhp, $penanggungJawab, '200.000')
            ->assertSessionHasErrors('nilai_selesai', null, 'setoran_'.$penanggungJawab->id);

        $this->actingAs($this->pengelola)->post(route('lhp-inspektorat.setoran.store', [$lhp->id, $penanggungJawab->id]), [
            'nilai_selesai' => '50.000',
        ])->assertSessionHasErrors('dokumen', null, 'setoran_'.$penanggungJawab->id);

        $this->assertSame(1, $penanggungJawab->setorans()->menungguValidasi()->count());
    }

    public function test_setoran_yang_sudah_disetujui_tidak_bisa_dibatalkan_dan_lhp_belum_disetujui_ditolak(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $setoranLhp = $this->penanggungJawab($lhp)->setorans()->firstOrFail();

        $this->actingAs($this->pengelola)
            ->delete(route('lhp-inspektorat.setoran.destroy', [$lhp->id, $setoranLhp->id]))
            ->assertForbidden();
        $this->actingAs($this->verifikator)
            ->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoranLhp->id]), ['status' => 'setuju'])
            ->assertForbidden();

        $draft = $this->buatLhpDenganPenanggungJawab(LhpInspektorat::STATUS_DRAFT);
        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.setoran.index', $draft->id))->assertForbidden();
        $this->ajukanSetoran($draft, $this->penanggungJawab($draft))->assertForbidden();
    }

    public function test_verifikator_tidak_bisa_mengajukan_dan_pengelola_tidak_bisa_memverifikasi(): void
    {
        $lhp = $this->buatLhpDenganPenanggungJawab();
        $penanggungJawab = $this->penanggungJawab($lhp);

        $this->actingAs($this->verifikator)->post(route('lhp-inspektorat.setoran.store', [$lhp->id, $penanggungJawab->id]), [
            'nilai_selesai' => '1.000',
        ])->assertForbidden();

        $this->ajukanSetoran($lhp, $penanggungJawab);
        $setoran = $penanggungJawab->setorans()->reorder('id', 'desc')->firstOrFail();

        $this->actingAs($this->pengelola)
            ->post(route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]), ['status' => 'setuju'])
            ->assertForbidden();
        $this->assertSame(LhpInspektoratPenanggungJawabSetoran::STATUS_MENUNGGU_VALIDASI, $setoran->refresh()->status_validasi);
    }
}
