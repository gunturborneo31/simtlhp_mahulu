<?php

namespace Tests\Feature;

use App\Models\Rekomendasi;
use App\Models\Temuan;
use Database\Seeders\MasterKodePermenpan42Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterKodePermenpan42SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_dapat_diulang_tanpa_menggandakan_kode(): void
    {
        $this->seed(MasterKodePermenpan42Seeder::class);
        $this->seed(MasterKodePermenpan42Seeder::class);

        $this->assertDatabaseCount('temuans', 89);
        $this->assertDatabaseCount('rekomendasis', 14);
    }

    public function test_seeder_tidak_menimpa_isian_admin(): void
    {
        $temuan = Temuan::create(['kode_kelompok' => '1', 'deskripsi_kelompok' => 'Isian Admin', 'kode_sub_kelompok' => '01', 'deskripsi_sub_kelompok' => 'Sub Admin', 'kode_jenis' => '04', 'deskripsi_jenis' => 'Jenis Admin']);
        $rekomendasi = Rekomendasi::create(['kode_rekomendasi' => '05', 'uraian' => 'Uraian Admin']);

        $this->seed(MasterKodePermenpan42Seeder::class);

        $this->assertSame(['Isian Admin', 'Sub Admin', 'Jenis Admin'], array_values($temuan->refresh()->only(['deskripsi_kelompok', 'deskripsi_sub_kelompok', 'deskripsi_jenis'])));
        $this->assertSame('Uraian Admin', $rekomendasi->refresh()->uraian);
        $this->assertDatabaseCount('temuans', 89);
    }

    public function test_seeder_memperbaiki_contoh_lama_yang_tertukar_pada_baris_yang_sama(): void
    {
        $temuan = Temuan::create(['kode_kelompok' => '1', 'deskripsi_kelompok' => 'Temuan Kerugian Negara', 'kode_sub_kelompok' => '01', 'deskripsi_sub_kelompok' => 'Belanja atau pengadaan fiktif', 'kode_jenis' => '01', 'deskripsi_jenis' => 'Kerugian negara/daerah']);

        $this->seed(MasterKodePermenpan42Seeder::class);

        $this->assertSame('Belanja dan/atau pengadaan barang/jasa fiktif', $temuan->refresh()->deskripsi_jenis);
        $this->assertDatabaseCount('temuans', 89);
    }
}
