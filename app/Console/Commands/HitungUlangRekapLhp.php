<?php

namespace App\Console\Commands;

use App\Models\LhpInspektorat;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lhp:hitung-ulang-rekap')]
#[Description('Hitung ulang Jumlah Rekomendasi/Selesai/Dalam Proses/Belum/TDDAS/Sisa seluruh LHP Inspektorat dari Kategori rekomendasinya')]
class HitungUlangRekapLhp extends Command
{
    public function handle(): int
    {
        $total = 0;

        LhpInspektorat::query()->chunkById(100, function ($lhps) use (&$total): void {
            foreach ($lhps as $lhp) {
                $lhp->hitungUlangRekap();
                $total++;
            }
        });

        $this->info("Rekap {$total} LHP Inspektorat berhasil dihitung ulang.");

        return self::SUCCESS;
    }
}
