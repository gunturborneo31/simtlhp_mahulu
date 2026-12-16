<?php

namespace Tests\Feature;

use App\Models\LhpInspektorat;
use App\Models\LhpSubmission;
use App\Models\Opd;
use App\Models\Penandatangan;
use App\Models\Temuan;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterKodePermenpan42Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContohExcel2019Test extends TestCase
{
    use RefreshDatabase;

    private string $berkas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, MasterKodePermenpan42Seeder::class]);
        $this->berkas = tempnam(sys_get_temp_dir(), 'contoh');
        $rekomendasi = ['kode' => '01', 'uraian' => 'Setor', 'dok' => null, 'st' => 'B', 'tpgr' => [['nama' => 'Orang', 'jenis' => 'kampung', 'nilai' => 1000.5, 'ditarik' => 0.25]]];
        file_put_contents($this->berkas, json_encode([[
            'urut_opd' => 1, 'grup' => 'REG', 'obyek' => 'KAMPUNG UJI', 'nomor' => 'INSPEKTORAT-II/01/REG.I-2019', 'tanggal' => '2019-02-28', 'pagu' => 0, 'kecamatan' => null,
            'temuan' => [['kode' => '1.01.00', 'judul' => 'Satu', 'uraian' => 'U', 'rek' => [$rekomendasi]], ['kode' => null, 'judul' => 'Dua', 'uraian' => 'U', 'rek' => [[...$rekomendasi, 'tpgr' => []]]]],
        ]]));
    }

    protected function tearDown(): void
    {
        unlink($this->berkas);

        parent::tearDown();
    }

    public function test_muat_lalu_hapus_mengembalikan_database_seperti_semula(): void
    {
        $hitung = fn (): array => [LhpInspektorat::count(), LhpSubmission::count(), Opd::count(), Temuan::count(), Penandatangan::count()];
        $awal = $hitung();

        $this->artisan('contoh:excel-2019', ['aksi' => 'muat', '--berkas' => $this->berkas])->assertSuccessful();

        $lhp = LhpInspektorat::orderBy('id')->first();
        $this->assertSame(['setuju', 2019, '1.01.00'], [$lhp->status, $lhp->tahun_pemeriksaan, $lhp->temuan->kode_lengkap]);
        $this->assertSame('1000.25', (string) $lhp->rekomendasis->first()->tpgrs->first()->sisa);
        $this->assertFalse($lhp->temuan->is_active);

        $this->artisan('contoh:excel-2019', ['aksi' => 'muat', '--berkas' => $this->berkas])->assertFailed();
        $this->artisan('contoh:excel-2019', ['aksi' => 'hapus'])->assertSuccessful();
        $this->assertSame($awal, $hitung());
    }

    public function test_hapus_tidak_menyentuh_data_lain(): void
    {
        $this->artisan('contoh:excel-2019', ['aksi' => 'muat', '--berkas' => $this->berkas])->assertSuccessful();
        $asli = LhpInspektorat::orderBy('id')->first()->replicate();
        $asli->judul_laporan = 'LHP asli';
        $asli->save();

        $this->artisan('contoh:excel-2019', ['aksi' => 'hapus'])->assertSuccessful();

        $this->assertModelExists($asli);
        $this->assertNotNull($asli->refresh()->opd, 'OPD yang dipakai LHP asli tidak boleh terhapus.');
        $this->assertNotNull($asli->temuan);
    }

    public function test_muat_gagal_bila_berkas_tidak_ada(): void
    {
        $this->artisan('contoh:excel-2019', ['aksi' => 'muat', '--berkas' => '/tidak/ada.json'])->assertFailed();
        $this->assertDatabaseCount('lhp_inspektorats', 0);
    }
}
