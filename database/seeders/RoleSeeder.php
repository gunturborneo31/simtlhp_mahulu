<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'Admin', 'description' => 'Hak akses penuh ke seluruh modul dan Master Data'],
            ['name' => 'Verifikator', 'description' => 'Akses khusus untuk memvalidasi (Setuju/Tolak) data pengajuan LHP'],
            ['name' => 'Pengelola Data', 'description' => 'Akses untuk melakukan input, pengelolaan data, dan pengajuan LHP'],
            ['name' => 'Petugas Penomoran', 'description' => 'Akses untuk memeriksa pengajuan dan menetapkan nomor LHP & NHP'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
