<?php

namespace App\Imports;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Membaca file "Matriks Pemantauan Tindak Lanjut" BPK RI (Lampiran 1) menjadi
 * isian matriks Temuan → Rekomendasi pada form LHP BPK RI.
 *
 * Kolom (nomor kolom di baris 8 file): A No, B Judul Temuan, C Jml, D Nilai Temuan,
 * E Uraian Rekomendasi, F Jml, G Nilai Rekomendasi, H Tindak Lanjut Entitas,
 * I/J Sesuai, K/L Belum Sesuai, M/N Belum Ditindaklanjuti, O/P TDTL (Jml/Nilai),
 * Q Kesimpulan, R Nilai Penyetoran. Rumus dihitung lebih dulu.
 */
class MatriksPemantauanBpkImport
{
    /**
     * Kolom Jml/Nilai hasil pemantauan per status: [indeks kolom Jml, indeks kolom Nilai].
     *
     * @var array<string, array{0: int, 1: int}>
     */
    private const KOLOM_STATUS = [
        'sesuai' => [8, 9],
        'belum_sesuai' => [10, 11],
        'belum_ditindaklanjuti' => [12, 13],
        'tddas' => [14, 15],
    ];

    /**
     * @return array{judul_laporan: string|null, temuan: array<int, array<string, mixed>>}
     */
    public function baca(UploadedFile $file): array
    {
        // Hanya kolom A-R sampai baris data terakhir yang dibaca: file hasil olahan Excel
        // sering memiliki format sampai kolom XFD, yang membuat pembacaan seluruh sheet
        // memakan puluhan detik.
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($file->getRealPath())->getSheet(0);

        return $this->uraikan($sheet->rangeToArray('A1:R'.$sheet->getHighestDataRow(), null, true, false));
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{judul_laporan: string|null, temuan: array<int, array<string, mixed>>}
     */
    public function uraikan(array $rows): array
    {
        $judulLaporan = null;
        $mulai = null;

        foreach ($rows as $index => $row) {
            $teksA = $this->teks($row[0] ?? null);

            if ($judulLaporan === null && $teksA !== null && stripos($teksA, 'Laporan Hasil Pemeriksaan') === 0) {
                $judulLaporan = $teksA;
            }

            // Baris penomoran kolom (1, 2, 3, ...) menandai akhir kepala tabel.
            if ((int) ($row[0] ?? 0) === 1 && (int) ($row[1] ?? 0) === 2 && (int) ($row[2] ?? 0) === 3) {
                $mulai = $index + 1;
                break;
            }
        }

        $temuan = [];

        foreach (array_slice($rows, $mulai ?? 8) as $row) {
            $judul = $this->teks($row[1] ?? null);

            if ($judul !== null && strcasecmp($judul, 'Jumlah') === 0) {
                break;
            }

            if ($judul !== null) {
                $temuan[] = [
                    'judul_temuan' => $judul,
                    'jumlah_temuan' => $this->jumlah($row[2] ?? null, 1),
                    'nilai_temuan' => $this->angka($row[3] ?? null),
                    'rekomendasi' => [],
                ];
            }

            $uraian = $this->teks($row[4] ?? null);

            if ($uraian === null || $temuan === []) {
                continue;
            }

            $temuan[array_key_last($temuan)]['rekomendasi'][] = $this->rekomendasi($row, $uraian);
        }

        return ['judul_laporan' => $judulLaporan, 'temuan' => $temuan];
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<string, mixed>
     */
    private function rekomendasi(array $row, string $uraian): array
    {
        $status = 'belum_ditindaklanjuti';

        foreach (self::KOLOM_STATUS as $kode => [$kolomJml]) {
            if ($this->angka($row[$kolomJml] ?? null) > 0) {
                $status = $kode;
                break;
            }
        }

        $hasil = [
            'uraian_rekomendasi' => $uraian,
            'jumlah_rekomendasi' => $this->jumlah($row[5] ?? null, 1),
            'nilai_rekomendasi' => $this->angka($row[6] ?? null),
            'tindak_lanjut' => $this->teks($row[7] ?? null),
            'status' => $status,
        ];

        foreach (self::KOLOM_STATUS as $kode => [$kolomJml, $kolomNilai]) {
            $hasil['jml_'.$kode] = $this->jumlah($row[$kolomJml] ?? null, 0);
            $hasil['nilai_'.$kode] = $this->angka($row[$kolomNilai] ?? null);
        }

        return [
            ...$hasil,
            'kesimpulan' => $this->teks($row[16] ?? null),
            'nilai_penyetoran' => $this->angka($row[17] ?? null),
        ];
    }

    private function teks(mixed $nilai): ?string
    {
        $teks = trim(str_replace(["\r\n", "\r"], "\n", (string) $nilai));

        return $teks === '' ? null : $teks;
    }

    /** Isi kolom Jml; sel kosong memakai nilai bawaan. */
    private function jumlah(mixed $nilai, int $bawaan): int
    {
        return is_numeric($nilai) ? max(0, (int) round((float) $nilai)) : $bawaan;
    }

    private function angka(mixed $nilai): float
    {
        return is_numeric($nilai) ? round((float) $nilai, 2) : 0.0;
    }
}
