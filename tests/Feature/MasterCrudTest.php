<?php

namespace Tests\Feature;

use App\Models\BidangWilayahKerja;
use App\Models\JenisKerugian;
use App\Models\JenisPengawasan;
use App\Models\JenisStatus;
use App\Models\LhpBpkRi;
use App\Models\Opd;
use App\Models\Panduan;
use App\Models\Penandatangan;
use App\Models\Rekomendasi;
use App\Models\Role;
use App\Models\Temuan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create([
            'role_id' => Role::where('name', 'Admin')->value('id'),
        ]);
    }

    public function test_guest_dialihkan_ke_login(): void
    {
        $this->get(route('master.users.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_ditolak_mengakses_master(): void
    {
        $pengelola = User::factory()->create([
            'role_id' => Role::where('name', 'Pengelola Data')->value('id'),
        ]);

        $this->actingAs($pengelola)->get(route('master.users.index'))->assertForbidden();
        $this->actingAs($pengelola)->get(route('master.bidang-wilayah-kerja.index'))->assertForbidden();
    }

    public function test_admin_dapat_melihat_list_master(): void
    {
        BidangWilayahKerja::create(['name' => 'IRBAN I']);

        $this->actingAs($this->admin)
            ->get(route('master.bidang-wilayah-kerja.index'))
            ->assertOk()
            ->assertSee('Bidang / Wilayah Kerja')
            ->assertSee('IRBAN I')
            ->assertSee('+ Tambah');
    }

    public function test_halaman_form_tambah_dan_edit_setiap_master_dapat_dibuka(): void
    {
        $this->seed(DatabaseSeeder::class);
        Temuan::create(['kode_kelompok' => '1', 'deskripsi_kelompok' => 'A', 'kode_sub_kelompok' => '01', 'deskripsi_sub_kelompok' => 'B', 'kode_jenis' => '01', 'deskripsi_jenis' => 'C']);
        Panduan::create(['judul' => 'P', 'url' => 'https://contoh.test', 'hak_akses' => ['Admin']]);
        Penandatangan::factory()->create();

        $model = [
            'users' => User::class,
            'bidang-wilayah-kerja' => BidangWilayahKerja::class,
            'jenis-pengawasan' => JenisPengawasan::class,
            'jenis-kerugian' => JenisKerugian::class,
            'temuan' => Temuan::class,
            'jenis-status' => JenisStatus::class,
            'rekomendasi' => Rekomendasi::class,
            'panduan' => Panduan::class,
            'opd' => Opd::class,
            'penandatangan' => Penandatangan::class,
        ];

        foreach ($model as $slug => $kelas) {
            $this->actingAs($this->admin)->get(route("master.{$slug}.index"))->assertOk();
            $this->actingAs($this->admin)->get(route("master.{$slug}.create"))->assertOk()->assertSee('Simpan');
            $this->actingAs($this->admin)->get(route("master.{$slug}.edit", $kelas::value('id')))->assertOk()->assertSee('Simpan');
        }
    }

    public function test_admin_dapat_menambah_data_master(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.bidang-wilayah-kerja.store'), ['name' => 'IRBAN II', 'is_active' => 1])
            ->assertRedirect(route('master.bidang-wilayah-kerja.index'))
            ->assertSessionHas('success', 'Data Bidang / Wilayah Kerja berhasil ditambahkan!');

        $this->assertDatabaseHas('bidang_wilayah_kerjas', ['name' => 'IRBAN II']);
    }

    public function test_admin_dapat_menambah_penandatangan_laporan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.penandatangan.store'), [
                'posisi' => 'kiri',
                'keterangan_atas' => 'Mengetahui,',
                'jabatan' => 'Sekretaris',
                'nama' => 'Contoh Pejabat',
                'nip' => '198001012000011001',
                'is_active' => 1,
            ])
            ->assertRedirect(route('master.penandatangan.index'));

        $this->assertDatabaseHas('penandatangans', ['posisi' => 'kiri', 'nama' => 'Contoh Pejabat']);

        $this->actingAs($this->admin)
            ->post(route('master.penandatangan.store'), ['posisi' => 'tengah', 'jabatan' => 'X', 'nama' => 'Y', 'is_active' => 1])
            ->assertSessionHasErrors('posisi');
    }

    public function test_admin_dapat_mengubah_data_master(): void
    {
        $bidang = BidangWilayahKerja::create(['name' => 'IRBAN I']);

        $this->actingAs($this->admin)
            ->put(route('master.bidang-wilayah-kerja.update', $bidang->id), ['name' => 'IRBAN I (Revisi)', 'is_active' => 0])
            ->assertRedirect(route('master.bidang-wilayah-kerja.index'));

        $this->assertDatabaseHas('bidang_wilayah_kerjas', ['id' => $bidang->id, 'name' => 'IRBAN I (Revisi)', 'is_active' => false]);

        $this->actingAs($this->admin)
            ->get(route('master.bidang-wilayah-kerja.index'))
            ->assertSee('Nonaktif');
    }

    public function test_admin_dapat_menghapus_data_master(): void
    {
        $bidang = BidangWilayahKerja::create(['name' => 'IRBAN I']);

        $this->actingAs($this->admin)
            ->delete(route('master.bidang-wilayah-kerja.destroy', $bidang->id))
            ->assertRedirect(route('master.bidang-wilayah-kerja.index'))
            ->assertSessionHas('success', 'Data Bidang / Wilayah Kerja berhasil dihapus!');

        $this->assertDatabaseMissing('bidang_wilayah_kerjas', ['id' => $bidang->id]);
    }

    public function test_master_yang_masih_dipakai_lhp_tidak_bisa_dihapus(): void
    {
        $bidang = BidangWilayahKerja::create(['name' => 'IRBAN I']);
        DB::table('lhp_inspektorats')->insert([
            'nomor_lhp' => '1/LHP',
            'tanggal_lhp' => '2023-01-01',
            'judul_laporan' => 'LHP Uji',
            'tahun_pemeriksaan' => 2023,
            'tahun_anggaran_diawasi' => 2023,
            'bidang_wilayah_kerja_id' => $bidang->id,
            'nomor_st' => '1/ST',
            'tanggal_st' => '2023-01-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->delete(route('master.bidang-wilayah-kerja.destroy', $bidang->id))
            ->assertRedirect(route('master.bidang-wilayah-kerja.index'))
            ->assertSessionHas('error', 'Data Bidang / Wilayah Kerja tidak dapat dihapus karena masih digunakan pada data LHP.');

        $this->assertDatabaseHas('bidang_wilayah_kerjas', ['id' => $bidang->id]);
    }

    public function test_admin_tidak_bisa_menghapus_akun_sendiri(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('master.users.destroy', $this->admin->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_tidak_bisa_menonaktifkan_akun_sendiri(): void
    {
        $this->actingAs($this->admin)
            ->put(route('master.users.update', $this->admin->id), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'username' => $this->admin->username,
                'role_id' => $this->admin->role_id,
                'tahun_aktif' => 2023,
                'is_active' => 0,
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($this->admin->refresh()->is_active);
    }

    public function test_admin_dapat_menambah_panduan_dengan_hak_akses(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.panduan.store'), [
                'judul' => 'Cara Input LHP',
                'url' => 'https://contoh.test/panduan',
                'hak_akses' => ['Pengelola Data'],
            ])
            ->assertRedirect(route('master.panduan.index'));

        $this->assertSame(['Pengelola Data'], Panduan::firstOrFail()->hak_akses);

        $this->actingAs($this->admin)
            ->post(route('master.panduan.store'), ['judul' => 'Tanpa Akses', 'url' => 'https://contoh.test'])
            ->assertSessionHasErrors('hak_akses');
    }

    public function test_halaman_panduan_hanya_menampilkan_sesuai_hak_akses(): void
    {
        Panduan::create(['judul' => 'Panduan Pengelola', 'url' => 'https://contoh.test/a', 'hak_akses' => ['Pengelola Data']]);
        Panduan::create(['judul' => 'Panduan Verifikator', 'url' => 'https://contoh.test/b', 'hak_akses' => ['Verifikator']]);

        $pengelola = User::factory()->create(['role_id' => Role::where('name', 'Pengelola Data')->value('id')]);

        $this->actingAs($pengelola)
            ->get(route('panduan.index'))
            ->assertOk()
            ->assertSee('Panduan Pengelola')
            ->assertDontSee('Panduan Verifikator');

        $this->actingAs($this->admin)
            ->get(route('panduan.index'))
            ->assertSee('Panduan Pengelola')
            ->assertSee('Panduan Verifikator');
    }

    public function test_admin_dapat_menambah_user_dengan_konfirmasi_password(): void
    {
        $payload = [
            'name' => 'Pengelola Baru',
            'email' => 'pengelola@simtlhp.test',
            'username' => 'pengelola',
            'role_id' => Role::where('name', 'Pengelola Data')->value('id'),
            'phone' => '62877129387',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'tahun_aktif' => 2023,
            'is_active' => 1,
        ];

        $this->actingAs($this->admin)
            ->post(route('master.users.store'), $payload)
            ->assertRedirect(route('master.users.index'));

        $user = User::where('username', 'pengelola')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_password_tidak_cocok_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.users.store'), [
                'name' => 'X',
                'email' => 'x@simtlhp.test',
                'username' => 'x',
                'role_id' => Role::where('name', 'Admin')->value('id'),
                'password' => 'rahasia123',
                'password_confirmation' => 'beda',
                'tahun_aktif' => 2023,
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['username' => 'x']);
    }

    public function test_edit_user_tanpa_password_tidak_mengubah_password(): void
    {
        $user = User::factory()->create([
            'username' => 'tetap',
            'password' => 'passwordlama',
            'role_id' => Role::where('name', 'Verifikator')->value('id'),
            'tahun_aktif' => 2023,
        ]);

        $this->actingAs($this->admin)
            ->put(route('master.users.update', $user->id), [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'username' => 'tetap',
                'role_id' => $user->role_id,
                'password' => '',
                'password_confirmation' => '',
                'tahun_aktif' => 2023,
                'is_active' => 0,
            ])
            ->assertRedirect(route('master.users.index'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertFalse($user->is_active);
        $this->assertTrue(Hash::check('passwordlama', $user->password));
    }

    public function test_admin_dapat_menambah_master_temuan_enam_field(): void
    {
        $payload = [
            'kode_kelompok' => '1',
            'deskripsi_kelompok' => 'Temuan Kerugian Negara',
            'kode_sub_kelompok' => '01',
            'deskripsi_sub_kelompok' => 'Belanja perjalanan dinas fiktif',
            'kode_jenis' => '01',
            'deskripsi_jenis' => 'Kerugian negara atau kerugian daerah',
            'is_active' => 1,
        ];

        $this->actingAs($this->admin)
            ->post(route('master.temuan.store'), $payload)
            ->assertRedirect(route('master.temuan.index'));

        $this->assertDatabaseHas('temuans', $payload);
        $this->assertSame(1, Temuan::count());
    }

    public function test_kode_status_yang_dipakai_rekap_tidak_bisa_diganti(): void
    {
        $status = JenisStatus::create(['kode_status' => 'S', 'jenis_status' => 'Selesai']);

        $this->actingAs($this->admin)->put(route('master.jenis-status.update', $status->id), ['kode_status' => 'SLS', 'jenis_status' => 'Selesai'])
            ->assertSessionHasErrors('kode_status');
        $this->put(route('master.jenis-status.update', $status->id), ['kode_status' => 'S', 'jenis_status' => 'Sudah Selesai'])->assertSessionHasNoErrors();
        $this->assertSame('Sudah Selesai', $status->refresh()->jenis_status);
    }

    public function test_opd_yang_dipakai_rekomendasi_bpk_tidak_bisa_dihapus(): void
    {
        $opd = Opd::create(['kode' => 'X.99', 'nama' => 'OPD Rekomendasi']);
        $st = LhpBpkRi::create(['nomor_st' => '1', 'tanggal_st' => '2023-01-01', 'tanggal_mulai_st' => '2023-01-01', 'tanggal_berakhir_st' => '2023-01-02', 'perihal_surat_tugas' => 'X']);
        $st->lhps()->create(['nomor_lhp' => '1', 'tanggal_lhp' => '2023-01-01', 'tahun_pemeriksaan' => 2023])
            ->subObjeks()->create(['nama_sub_objek' => 'A'])
            ->temuans()->create(['judul_temuan' => 'T', 'nilai_temuan' => 0])
            ->rekomendasis()->create(['uraian_rekomendasi' => 'R', 'nilai_rekomendasi' => 0, 'status' => 'sesuai', 'opd_id' => $opd->id]);

        $this->actingAs($this->admin)->delete(route('master.opd.destroy', $opd->id))->assertSessionHas('error');
        $this->assertModelExists($opd);
    }
}
