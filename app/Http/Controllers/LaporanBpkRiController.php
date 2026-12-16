<?php

namespace App\Http\Controllers;

use App\Services\LaporanBpkRi;
use App\Services\PenyusunLaporan;

/**
 * Laporan LHP BPK RI (2.2 dst.).
 */
class LaporanBpkRiController extends LaporanController
{
    public function __construct(private LaporanBpkRi $laporan) {}

    protected function penyusun(): PenyusunLaporan
    {
        return $this->laporan;
    }

    protected function sumber(): string
    {
        return 'bpk-ri';
    }

    protected function rute(): string
    {
        return 'laporan-bpk-ri';
    }

    protected function bagian(): string
    {
        return 'BPK RI';
    }
}
