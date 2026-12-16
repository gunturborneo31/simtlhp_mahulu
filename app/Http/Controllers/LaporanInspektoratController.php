<?php

namespace App\Http\Controllers;

use App\Services\LaporanInspektorat;
use App\Services\PenyusunLaporan;

/**
 * Laporan LHP Inspektorat 1.2–1.7.
 */
class LaporanInspektoratController extends LaporanController
{
    public function __construct(private LaporanInspektorat $laporan) {}

    protected function penyusun(): PenyusunLaporan
    {
        return $this->laporan;
    }

    protected function sumber(): string
    {
        return 'inspektorat';
    }

    protected function rute(): string
    {
        return 'laporan-inspektorat';
    }

    protected function bagian(): string
    {
        return 'Inspektorat';
    }

    protected function catatan(): ?string
    {
        return 'Hanya memuat LHP berstatus Setuju.';
    }
}
