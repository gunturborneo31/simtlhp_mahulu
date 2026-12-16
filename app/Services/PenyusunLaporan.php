<?php

namespace App\Services;

use App\Exports\BukuLaporan;

/**
 * Kontrak penyusun data laporan (Inspektorat & BPK RI) yang dipakai LaporanController.
 */
interface PenyusunLaporan
{
    /**
     * @return array<string, array{menu: string, filter: array<int, string>}>
     */
    public function daftar(): array;

    /**
     * @param  array<string, int|string>  $filter
     * @return array{judul: array<int, string>, ringkasan: array<int, string>, data: array<string, mixed>}
     */
    public function susun(string $laporan, array $filter): array;

    /**
     * @return array<string, mixed>
     */
    public function pilihanFilter(?int $tahun): array;

    /**
     * File Excel sesuai format acuan Inspektorat; null bila laporan memakai ekspor tabel umum.
     *
     * @param  array<string, mixed>  $hasil
     * @param  array<string, int|string>  $filter
     * @param  array<string, mixed>  $tandaTangan
     */
    public function ekspor(string $laporan, array $hasil, array $filter, array $tandaTangan): ?BukuLaporan;
}
