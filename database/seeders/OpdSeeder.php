<?php

namespace Database\Seeders;

use App\Models\Opd;
use Illuminate\Database\Seeder;

class OpdSeeder extends Seeder
{
    /**
     * Contoh OPD persis yang terlihat pada screenshot manual (p15, p37);
     * daftar lengkap SKPD dikelola Admin lewat Master OPD.
     */
    public function run(): void
    {
        Opd::updateOrCreate(
            ['kode' => '1.01.0.00.0.00.01.0000'],
            ['kode' => '1.01.0.00.0.00.01.0000', 'nama' => 'DINAS PENDIDIKAN'],
        );
    }
}
