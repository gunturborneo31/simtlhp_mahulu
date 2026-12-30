<?php

namespace Tests\Feature;

use App\Models\BidangWilayahKerja;
use App\Models\Document;
use App\Models\JenisPengawasan;
use App\Models\LhpInspektorat;
use App\Models\Opd;
use App\Models\Penomoran;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PenomoranTest extends TestCase
{
    use RefreshDatabase;

    private User $pengelola;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->travelTo('2027-02-10 04:00:00');
        $this->pengelola = $this->buatUser('Pengelola Data');
        $this->petugas = $this->buatUser('Petugas Penomoran');
    }

    private function buatUser(string $peran): User
    {
        return User::factory()->create(['role_id' => Role::where('name', $peran)->value('id'), 'tahun_aktif' => 2027]);
    }

    /**
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return [
            'jenis_dokumen' => 'LHP', 'kode_jenis' => 'AUD', 'judul' => 'Audit Kinerja', 'opd_id' => Opd::value('id'),
            'nomor_st' => 'ST/01/2026', 'tanggal_st' => '2026-12-01',
            'berkas_draf' => UploadedFile::fake()->create('draf.pdf', 10, 'application/pdf'),
            'berkas_st' => UploadedFile::fake()->create('st.pdf', 10, 'application/pdf'),
            ...$ubah,
        ];
    }

    private function ajukan(array $ubah = []): Penomoran
    {
        $this->actingAs($this->pengelola)->post(route('penomoran.store'), $this->isian($ubah))
            ->assertRedirect(route('penomoran.index'))->assertSessionHasNoErrors();

        return Penomoran::latest('id')->firstOrFail();
    }

    private function tetapkan(Penomoran $penomoran, string $tanggal): Penomoran
    {
        $this->actingAs($this->petugas)->post(route('penomoran.tetapkan', $penomoran->id), ['tanggal_terbit' => $tanggal])->assertSessionHasNoErrors();

        return $penomoran->refresh();
    }

    public function test_pengajuan_wajib_menyertakan_draf_final_dan_surat_tugas(): void
    {
        $this->actingAs($this->pengelola)->post(route('penomoran.store'), $this->isian(['berkas_draf' => null, 'berkas_st' => null]))
            ->assertSessionHasErrors(['berkas_draf', 'berkas_st']);
        $this->assertSame(0, Penomoran::count());

        $penomoran = $this->ajukan();
        $this->assertSame([Penomoran::STATUS_MENUNGGU, null], [$penomoran->status, $penomoran->nomor]);
        $this->assertSame(2, $penomoran->documents()->count());
        $this->actingAs($this->petugas)->get(route('penomoran.berkas', $penomoran->documents()->value('id')))->assertOk();
    }

    public function test_nomor_mengikuti_format_pedoman_dan_urutan_lhp_nhp_terpisah(): void
    {
        // Tahun & bulan mengikuti tanggal terbit, bukan tanggal Surat Tugas (2026).
        $this->assertSame('700.1.2.1/001/LHP/AUD/INSPEKTORAT/I/2027', $this->tetapkan($this->ajukan(), '2027-01-05')->nomor);
        $this->assertSame('700.1.2.1/002/LHP/REV/INSPEKTORAT/II/2027', $this->tetapkan($this->ajukan(['kode_jenis' => 'REV']), '2027-02-01')->nomor);
        $this->assertSame('700.1.2.1/001/NHP/PL/INSPEKTORAT/I/2027', $this->tetapkan($this->ajukan(['jenis_dokumen' => 'NHP', 'kode_jenis' => 'PL']), '2027-01-20')->nomor);

        $this->travelTo('2028-01-03 04:00:00');
        $this->assertSame('700.1.2.1/001/LHP/AUD/INSPEKTORAT/I/2028', $this->tetapkan($this->ajukan(), '2028-01-03')->nomor);
    }

    public function test_tanggal_terbit_harus_kronologis_tidak_di_masa_depan_dan_mulai_2027(): void
    {
        $this->tetapkan($this->ajukan(), '2027-02-01');
        $kedua = $this->ajukan();

        foreach (['2027-01-31', '2027-02-11', '2026-12-31', ''] as $tanggal) {
            $this->actingAs($this->petugas)->post(route('penomoran.tetapkan', $kedua->id), ['tanggal_terbit' => $tanggal])->assertSessionHasErrors('tanggal_terbit');
            $this->assertSame([Penomoran::STATUS_MENUNGGU, null], [$kedua->refresh()->status, $kedua->nomor]);
        }

        // 1 Januari pukul 07.00 WITA masih 31 Desember menurut UTC.
        $this->travelTo('2027-12-31 23:00:00');
        $this->assertSame('2028-01-01', Penomoran::hariIni()->toDateString());
        $this->assertSame('700.1.2.1/001/LHP/AUD/INSPEKTORAT/I/2028', $this->tetapkan($kedua, '2028-01-01')->nomor);
    }

    public function test_nomor_yang_sudah_ditetapkan_terkunci(): void
    {
        $penomoran = $this->tetapkan($this->ajukan(), '2027-02-01');
        $nomor = $penomoran->nomor;

        $this->actingAs($this->petugas)->post(route('penomoran.tetapkan', $penomoran->id), ['tanggal_terbit' => '2027-02-05'])->assertSessionHasErrors('tanggal_terbit');
        $this->actingAs($this->petugas)->post(route('penomoran.kembalikan', $penomoran->id), ['catatan' => 'x'])->assertForbidden();
        foreach ([$this->pengelola, User::where('username', 'admin')->firstOrFail()] as $user) {
            $this->actingAs($user)->put(route('penomoran.update', $penomoran->id), $this->isian(['judul' => 'Lain']))->assertForbidden();
            $this->actingAs($user)->delete(route('penomoran.destroy', $penomoran->id))->assertForbidden();
        }
        $this->assertSame([$nomor, 'Audit Kinerja'], [$penomoran->refresh()->nomor, $penomoran->judul]);
    }

    public function test_hak_akses_pengajuan_dan_penetapan(): void
    {
        $penomoran = $this->ajukan();

        $this->actingAs($this->pengelola)->post(route('penomoran.tetapkan', $penomoran->id), ['tanggal_terbit' => '2027-02-01'])->assertForbidden();
        $this->actingAs($this->petugas)->get(route('penomoran.create'))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('lhp-inspektorat.create'))->assertForbidden();
        // Pengaju lain tidak bisa mengubah pengajuan orang lain.
        $this->actingAs($this->buatUser('Pengelola Data'))->get(route('penomoran.edit', $penomoran->id))->assertForbidden();
        $this->actingAs($this->buatUser('Verifikator'))->get(route('penomoran.index'))->assertOk()->assertDontSee('Tetapkan Nomor')->assertDontSee('+ Ajukan Nomor');
        $this->actingAs($this->petugas)->get(route('penomoran.index'))->assertOk()->assertSee('Tetapkan Nomor')->assertDontSee('+ Ajukan Nomor');
    }

    public function test_pengajuan_dikembalikan_diperbaiki_lalu_dihapus(): void
    {
        $penomoran = $this->ajukan();
        $berkasLama = $penomoran->documents()->where('document_type', Document::JENIS_PENOMORAN_ST)->value('file_path');

        $this->actingAs($this->petugas)->post(route('penomoran.kembalikan', $penomoran->id), ['catatan' => ''])->assertSessionHasErrors('catatan');
        $this->actingAs($this->petugas)->post(route('penomoran.kembalikan', $penomoran->id), ['catatan' => 'ST tidak terbaca'])->assertSessionHasNoErrors();
        $this->actingAs($this->pengelola)->get(route('penomoran.edit', $penomoran->id))->assertOk()->assertSee('ST tidak terbaca');

        // Hanya berkas yang diunggah ulang yang diganti.
        $this->actingAs($this->pengelola)->put(route('penomoran.update', $penomoran->id), $this->isian(['judul' => 'Audit Kinerja Revisi', 'berkas_draf' => null]))->assertSessionHasNoErrors();
        $this->assertSame([Penomoran::STATUS_MENUNGGU, null, 'Audit Kinerja Revisi'], [$penomoran->refresh()->status, $penomoran->catatan, $penomoran->judul]);
        $this->assertSame(2, $penomoran->documents()->count());
        Storage::disk('local')->assertMissing($berkasLama);

        $sisa = $penomoran->documents()->pluck('file_path')->all();
        $this->actingAs($this->pengelola)->delete(route('penomoran.destroy', $penomoran->id))->assertSessionHasNoErrors();
        $this->assertSame([0, 0], [Penomoran::count(), Document::count()]);
        Storage::disk('local')->assertMissing($sisa);
    }

    public function test_register_disaring_dan_diunduh_serta_mencatat_penyerahan(): void
    {
        $lhp = $this->tetapkan($this->ajukan(['judul' => '=1+1']), '2027-01-05');
        $nhp = $this->tetapkan($this->ajukan(['jenis_dokumen' => 'NHP', 'judul' => 'Naskah Kas']), '2027-01-06');

        $this->actingAs($this->petugas)->post(route('penomoran.serahkan', $lhp->id), ['tanggal_diserahkan' => '2027-01-04'])->assertSessionHasErrors('tanggal_diserahkan');
        $this->actingAs($this->petugas)->post(route('penomoran.serahkan', $lhp->id), ['tanggal_diserahkan' => '2027-01-08'])->assertSessionHasNoErrors();
        $this->actingAs($this->petugas)->post(route('penomoran.serahkan', $nhp->id), ['tanggal_diserahkan' => '2027-01-08'])->assertNotFound();

        $this->actingAs($this->petugas)->get(route('penomoran.index', ['jenis_dokumen' => 'NHP']))->assertOk()->assertSee($nhp->nomor)->assertDontSee($lhp->nomor);
        $this->actingAs($this->petugas)->get(route('penomoran.index', ['tahun' => 2028]))->assertOk()->assertDontSee($nhp->nomor);

        $unduhan = $this->actingAs($this->petugas)->get(route('penomoran.unduh', ['tahun' => 'semua', 'jenis_dokumen' => 'LHP']))->assertOk();
        $isi = IOFactory::load($unduhan->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, true, false);
        $this->assertCount(2, $isi);
        $this->assertSame(['001', $lhp->nomor, '05-01-2027', 'LHP'], array_slice($isi[1], 0, 4));
        $this->assertSame(['=1+1', '08-01-2027'], [$isi[1][5], $isi[1][11]]);
    }

    public function test_lhp_inspektorat_memakai_nomor_dari_register(): void
    {
        $register = $this->tetapkan($this->ajukan(), '2027-02-01');
        $nhp = $this->tetapkan($this->ajukan(['jenis_dokumen' => 'NHP']), '2027-02-01');
        $lhp = fn (array $ubah = []): LhpInspektorat => LhpInspektorat::create([...$this->isianLhp(), 'created_by' => $this->pengelola->id, ...$ubah]);
        $a = $lhp();
        $b = $lhp(['nomor_lhp' => 'LAMA/2']);
        $simpan = fn (LhpInspektorat $sasaran, array $ubah) => $this->actingAs($this->pengelola)->put(route('lhp-inspektorat.update', $sasaran->id), [...$this->isianLhp(), ...$ubah]);

        // LHP lama tetap diketik manual; terbit 2027 ke atas atau memakai nomor register harus lewat pilihan.
        $simpan($a, ['nomor_lhp' => 'LAMA/1-revisi'])->assertSessionHasNoErrors();
        $simpan($a, ['tanggal_lhp' => '2027-02-01'])->assertSessionHasErrors('penomoran_id');
        $simpan($a, ['nomor_lhp' => $register->nomor])->assertSessionHasErrors('penomoran_id');
        $simpan($a, ['penomoran_id' => $nhp->id])->assertSessionHasErrors('penomoran_id');

        // Nomor & tanggal diambil dari register walau ketikannya berbeda.
        $simpan($a, ['penomoran_id' => $register->id, 'nomor_lhp' => 'SALAH'])->assertSessionHasNoErrors();
        $this->assertSame([$register->nomor, '2027-02-01'], [$a->refresh()->nomor_lhp, $a->tanggal_lhp->toDateString()]);
        $simpan($a, ['nomor_lhp' => 'SALAH'])->assertSessionHasNoErrors();
        $this->assertSame([$register->nomor, $register->id], [$a->refresh()->nomor_lhp, (int) $a->penomoran_id]);

        // Satu nomor hanya untuk satu LHP.
        $simpan($b, ['penomoran_id' => $register->id])->assertSessionHasErrors('penomoran_id');
        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.edit', $a->id))->assertOk()->assertSee('<option value="'.$register->id.'" selected', false);
        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.create'))->assertOk()->assertDontSee($register->nomor);

        // LHP dihapus: nomornya tetap di register dan bisa dipilih lagi.
        $this->actingAs($this->pengelola)->delete(route('lhp-inspektorat.destroy', $a->id))->assertSessionHasNoErrors();
        $this->actingAs($this->pengelola)->get(route('lhp-inspektorat.create'))->assertSee($register->nomor);
    }

    /**
     * @return array<string, mixed>
     */
    private function isianLhp(): array
    {
        return [
            'nomor_lhp' => 'LAMA/1', 'tanggal_lhp' => '2025-05-01', 'judul_laporan' => 'LHP', 'tahun_pemeriksaan' => 2025, 'pagu_anggaran' => 0,
            'tahun_anggaran_diawasi' => 2025, 'bidang_wilayah_kerja_id' => BidangWilayahKerja::value('id'), 'jenis_pengawasan_id' => JenisPengawasan::value('id'),
            'jumlah_laporan' => 1, 'opd_id' => Opd::value('id'), 'nomor_st' => 'ST', 'tanggal_st' => '2025-04-01',
        ];
    }
}
