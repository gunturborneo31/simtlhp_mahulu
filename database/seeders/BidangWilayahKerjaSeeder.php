<?php

namespace Database\Seeders;

use App\Models\BidangWilayahKerja;
use Illuminate\Database\Seeder;

class BidangWilayahKerjaSeeder extends Seeder
{
    public function run(): void
    {
        BidangWilayahKerja::updateOrCreate(['name' => 'IRBAN I'], ['name' => 'IRBAN I']);
    }
}
