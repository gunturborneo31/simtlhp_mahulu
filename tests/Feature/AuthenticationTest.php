<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', 'Admin')->value('id'),
            'username' => 'admin',
            'tahun_aktif' => 2023,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    public function test_halaman_login_dapat_ditampilkan(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SIMTLHP')
            ->assertSee('Username')
            ->assertSee('Sign in');
    }

    public function test_user_dapat_login_dengan_username(): void
    {
        $user = $this->makeUser();

        $response = $this->post(route('login.attempt'), [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(2023, session('tahun_aktif'));
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->makeUser();

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'username' => 'admin',
            'password' => 'salah',
        ]);

        $response->assertRedirect(route('login'))->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_user_nonaktif_tidak_dapat_login(): void
    {
        $this->makeUser(['is_active' => false]);

        $this->post(route('login.attempt'), [
            'username' => 'admin',
            'password' => 'password',
        ])->assertSessionHasErrors(['username' => 'Akun Anda dinonaktifkan. Hubungi Admin.']);

        $this->assertGuest();
    }

    public function test_guest_dialihkan_ke_login_dari_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_dapat_logout(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_dapat_mengganti_tahun_aktif(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('tahun-aktif.update'), ['tahun' => 2022])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(2022, session('tahun_aktif'));
    }

    public function test_middleware_role_menolak_role_yang_tidak_diizinkan(): void
    {
        Route::get('khusus-admin', fn () => 'ok')
            ->middleware(['auth', 'role:Admin']);

        $pengelola = $this->makeUser([
            'username' => 'pengelola',
            'role_id' => Role::where('name', 'Pengelola Data')->value('id'),
        ]);

        $this->actingAs($pengelola)->get('khusus-admin')->assertForbidden();

        $admin = $this->makeUser(['username' => 'admin2']);
        $this->actingAs($admin)->get('khusus-admin')->assertOk();
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal_lalu_terbuka_kembali(): void
    {
        $this->freezeTime();
        $this->makeUser();
        $this->makeUser(['username' => 'pengguna2', 'email' => 'pengguna2@contoh.test']);

        foreach (range(1, 5) as $percobaan) {
            $this->post(route('login.attempt'), ['username' => 'admin', 'password' => 'salah']);
        }

        $this->post(route('login.attempt'), ['username' => 'ADMIN', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Terlalu banyak percobaan login. Coba lagi dalam 60 detik.']);
        $this->assertGuest();

        $this->post(route('login.attempt'), ['username' => 'pengguna2', 'password' => 'password']);
        $this->assertAuthenticated();
        $this->post(route('logout'));

        $this->travel(61)->seconds();
        $this->post(route('login.attempt'), ['username' => 'admin', 'password' => 'password']);
        $this->assertAuthenticated();
    }

    public function test_login_berhasil_menghapus_hitungan_gagal(): void
    {
        $this->makeUser();

        foreach (range(1, 2) as $putaran) {
            foreach (range(1, 4) as $percobaan) {
                $this->post(route('login.attempt'), ['username' => 'admin', 'password' => 'salah']);
            }

            $this->post(route('login.attempt'), ['username' => 'admin', 'password' => 'password']);
            $this->assertAuthenticated();
            $this->post(route('logout'));
        }
    }

    public function test_tanggal_di_layar_memakai_waktu_makassar(): void
    {
        $this->travelTo('2026-11-30 22:00:00');

        $this->actingAs($this->makeUser())
            ->get(route('dashboard'))
            ->assertSee('Selasa, 01 Desember 2026')
            ->assertSee('Desember 2026');
    }
}
