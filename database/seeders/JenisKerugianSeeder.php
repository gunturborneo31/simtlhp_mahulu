<?php

namespace Database\Seeders;

use App\Models\JenisKerugian;
use Illuminate\Database\Seeder;

class JenisKerugianSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Kerugian Negara', 'Kerugian Daerah', 'Kerugian Kampung'] as $name) {
            JenisKerugian::updateOrCreate(['name' => $name], ['name' => $name]);
        }
    }
}
