<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            JenisStatusSeeder::class,
            JenisPengawasanSeeder::class,
            JenisKerugianSeeder::class,
            BidangWilayahKerjaSeeder::class,
            OpdSeeder::class,
            RekomendasiSeeder::class,
        ]);

        User::updateOrCreate(['username' => 'admin'], [
            'name' => 'Admin',
            'email' => 'admin@simtlhp.test',
            'password' => 'password',
            'role_id' => Role::where('name', 'Admin')->value('id'),
            'tahun_aktif' => now()->year,
            'is_active' => true,
        ]);
    }
}
