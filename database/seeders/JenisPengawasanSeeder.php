<?php

namespace Database\Seeders;

use App\Models\JenisPengawasan;
use Illuminate\Database\Seeder;

class JenisPengawasanSeeder extends Seeder
{
    /**
     * Delapan jenis pengawasan persis baris laporan Rekapitulasi 1 (manual p30).
     */
    public function run(): void
    {
        $jenis = [
            'Audit Kinerja/Reguler/Rutin',
            'Audit Keuangan/Audit Ketaatan',
            'PDTT/Terpadu',
            'Audit Investigasi',
            'Pemtak',
            'Kasus/Khusus',
            'Probity Audit',
            'Audit Desa',
        ];

        foreach ($jenis as $name) {
            JenisPengawasan::updateOrCreate(['name' => $name], ['name' => $name]);
        }
    }
}
