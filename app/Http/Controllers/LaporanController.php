<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\Penandatangan;
use App\Services\PenyusunLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Halaman laporan view-only + filter + Download Excel (pola umum PRD §8.4 & §9.2).
 * Subkelas menentukan penyusun data, folder tabel, prefix route, dan label.
 */
abstract class LaporanController extends Controller
{
    /** Nilai filter Tahun untuk menampilkan seluruh tahun pemeriksaan. */
    public const SEMUA_TAHUN = 'semua';

    abstract protected function penyusun(): PenyusunLaporan;

    /** Folder tabel di resources/views/laporan/{sumber}. */
    abstract protected function sumber(): string;

    /** Prefix nama route, mis. "laporan-inspektorat". */
    abstract protected function rute(): string;

    /** Label breadcrumb, mis. "Inspektorat". */
    abstract protected function bagian(): string;

    /** Catatan kecil di samping tombol Download. */
    protected function catatan(): ?string
    {
        return null;
    }

    public function show(Request $request, string $laporan): View
    {
        $filter = $this->filter($request, $laporan);
        $filterData = $this->filterData($filter);

        return view('laporan.halaman', [
            'laporan' => $laporan,
            'sumber' => $this->sumber(),
            'rute' => $this->rute(),
            'bagian' => $this->bagian(),
            'catatan' => $this->catatan(),
            'konfigurasi' => $this->penyusun()->daftar()[$laporan],
            'filter' => $filter,
            'pilihan' => $this->penyusun()->pilihanFilter($filterData['tahun'] ?? null),
            'tandaTangan' => $this->tandaTangan(),
            ...$this->penyusun()->susun($laporan, $filterData),
        ]);
    }

    public function download(Request $request, string $laporan): BinaryFileResponse
    {
        $filter = $this->filterData($this->filter($request, $laporan));
        $hasil = $this->penyusun()->susun($laporan, $filter);
        $konfigurasi = $this->penyusun()->daftar()[$laporan];
        $menu = $konfigurasi['menu'];

        $export = $this->penyusun()->ekspor($laporan, $hasil, $filter, $this->tandaTangan()) ?? new LaporanExport(
            'laporan.excel',
            ['laporan' => $laporan, 'sumber' => $this->sumber(), ...$hasil],
            $menu,
            count($hasil['judul']) + count($hasil['ringkasan']) + 1,
            $konfigurasi['lebar_kolom'] ?? [],
            $this->tandaTangan(),
            $konfigurasi['format_kolom'] ?? [],
        );

        return Excel::download($export, Str::slug($this->bagian().' '.$menu.' '.($filter['tahun'] ?? 'semua tahun').' '.$this->pilihanStatus()->get($filter['status_tl'] ?? '')).'.xlsx');
    }

    /**
     * Pilihan filter Status Tindak Lanjut: kode status => label.
     *
     * @return Collection<string, string>
     */
    private function pilihanStatus(): Collection
    {
        return collect($this->penyusun()::PILIHAN_STATUS);
    }

    /**
     * Blok tanda tangan di bawah laporan: tempat & tanggal cetak serta penandatangan aktif (Master Penandatangan).
     *
     * @return array{tempat_tanggal: string, kiri: ?Penandatangan, kanan: ?Penandatangan}
     */
    private function tandaTangan(): array
    {
        return [
            'tempat_tanggal' => 'Ujoh Bilang, '.now(config('app.timezone_tampilan'))->locale('id')->translatedFormat('d F Y'),
            ...Penandatangan::untukLaporan(),
        ];
    }

    /**
     * Ambil filter yang berlaku untuk laporan ini; Tahun default = Tahun Aktif, Semester default = I.
     *
     * @return array<string, int|string>
     */
    private function filter(Request $request, string $laporan): array
    {
        $boleh = $this->penyusun()->daftar()[$laporan]['filter'];

        $data = $request->validate([
            'tahun' => ['nullable', 'regex:/^(semua|20\d{2}|2100)$/'],
            'semester' => ['nullable', 'in:0,1,2'],
            'opd_id' => ['nullable', 'integer'],
            'status_tl' => ['nullable', Rule::in($this->pilihanStatus()->keys())],
            'jenis_pengawasan_id' => ['nullable', 'integer'],
            'nomor_lhp' => ['nullable', 'string', 'max:255'],
            'nomor_st' => ['nullable', 'string', 'max:255'],
            'objek_pemeriksaan' => ['nullable', 'string', 'max:255'],
            'nama_sub_objek' => ['nullable', 'string', 'max:255'],
        ]);

        $filter = collect($data)->only($boleh)->filter(fn ($nilai) => $nilai !== null && $nilai !== '')->all();

        if (in_array('tahun', $boleh, true)) {
            $filter['tahun'] ??= (int) $request->session()->get('tahun_aktif', $request->user()->tahun_aktif ?? now()->year);
        }

        if (in_array('semester', $boleh, true)) {
            $filter['semester'] ??= 1;
        }

        foreach (['tahun', 'semester', 'opd_id', 'jenis_pengawasan_id'] as $angka) {
            if (isset($filter[$angka]) && $filter[$angka] !== self::SEMUA_TAHUN) {
                $filter[$angka] = (int) $filter[$angka];
            }
        }

        return $filter;
    }

    /**
     * Filter untuk penyusun laporan: Tahun "semua" berarti tanpa batas tahun (kunci tahun dibuang).
     *
     * @param  array<string, int|string>  $filter
     * @return array<string, int|string>
     */
    private function filterData(array $filter): array
    {
        return ($filter['tahun'] ?? null) === self::SEMUA_TAHUN ? collect($filter)->except('tahun')->all() : $filter;
    }
}
