<?php

namespace Database\Seeders;

use App\Models\Rekomendasi;
use Illuminate\Database\Seeder;

class RekomendasiSeeder extends Seeder
{
    /**
     * Contoh rekomendasi persis screenshot manual p28
     * ("Kode Rekomendasi = 09 (Perubahan atau perbaikan prosedur, peraturan dan kebijakan)").
     */
    public function run(): void
    {
        Rekomendasi::updateOrCreate(
            ['kode_rekomendasi' => '09'],
            ['kode_rekomendasi' => '09', 'uraian' => 'Perubahan atau perbaikan prosedur, peraturan dan kebijakan'],
        );
    }
}
