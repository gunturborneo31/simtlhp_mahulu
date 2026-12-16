<?php

namespace Database\Seeders;

use App\Models\JenisStatus;
use Illuminate\Database\Seeder;

class JenisStatusSeeder extends Seeder
{
    /**
     * Kode status persis nilai kolom "Kategori" pada aplikasi asli
     * (manual p26/p28: "Kategori = S (Selesai)", nilai lain: DP, B, TDDAS).
     */
    public function run(): void
    {
        $statuses = [
            ['kode_status' => 'S', 'jenis_status' => 'Selesai'],
            ['kode_status' => 'DP', 'jenis_status' => 'Dalam Proses'],
            ['kode_status' => 'B', 'jenis_status' => 'Belum Ditindaklanjuti'],
            ['kode_status' => 'TDDAS', 'jenis_status' => 'Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah'],
        ];

        foreach ($statuses as $status) {
            JenisStatus::updateOrCreate(['kode_status' => $status['kode_status']], $status);
        }
    }
}
