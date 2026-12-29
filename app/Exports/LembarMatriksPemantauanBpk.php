<?php

namespace App\Exports;

use App\Models\LhpBpkRiLhp;
use App\Models\LhpBpkRiSubObjekTemuan;
use App\Models\LhpBpkRiTemuanRekomendasi;
use App\Models\Opd;
use App\Services\LaporanBpkRi;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Acuan: "LHP Mahulu Tahun 2026.xlsx", Lampiran 1 "MATRIKS PEMANTAUAN TINDAK LANJUT" (kolom 1–18).
 * Satu lembar untuk satu LHP BPK RI.
 */
class LembarMatriksPemantauanBpk extends LembarAcuan
{
    private const RUPIAH = '[$IDR]\ #,##0.00';

    private const BARIS_DATA = 9;

    /**
     * Label status pada kepala tabel, persis seperti acuan.
     */
    private const LABEL_STATUS = ['Sesuai', 'Belum Sesuai', 'Belum Ditindaklanjuti', 'Tidak Dapat Ditindaklanjuti dengan alasan yang sah'];

    /**
     * @var array<int, array{0: int, 1: int}> Rentang baris tiap temuan pada kolom D.
     */
    private array $grupD = [];

    protected string $font = 'Times New Roman';

    protected float $ukuran = 10;

    /**
     * @param  array{lhp: LhpBpkRiLhp, temuans: Collection<int, LhpBpkRiSubObjekTemuan>}|null  $isi
     * @param  array<string, mixed>  $filter
     */
    public function __construct(private ?array $isi, private string $judul, array $filter)
    {
        parent::__construct([], $filter);
    }

    public function title(): string
    {
        return $this->judul;
    }

    protected function isi(): void
    {
        // Kolom 1–18 seperti acuan; kolom S tambahan: OPD Penanggung Jawab tiap rekomendasi.
        $this->lebarKolom([8.83, 20.66, 8.83, 18.16, 25.33, 8.83, 17.16, 40, 8.83, 16.16, 8.83, 17.5, 8.83, 17.16, 8.83, 12.5, 20.66, 20.5, 28]);
        $this->judulLembar();
        $this->kepala();
        $akhir = $this->baris();
        $this->jumlah($akhir);
        $this->cetak([0.25, 0.25, 0.5, 0.5], 5, 8);
    }

    private function judulLembar(): void
    {
        $lhp = $this->isi['lhp'] ?? null;
        $laporan = $lhp?->judul_laporan
            ?: 'Laporan Hasil Pemeriksaan BPK RI'.($lhp?->nomor_lhp ? ' Nomor '.$lhp->nomor_lhp : '').($lhp?->tahun_pemeriksaan ? ' Tahun '.$lhp->tahun_pemeriksaan : '');

        $this->gabung('A1:Q1', 'MATRIKS PEMANTAUAN TINDAK LANJUT');
        $this->tulis('R1', 'Lampiran 1');
        $this->gabung('A2:S2', $laporan);
        $this->gaya('A1:S2', ['font' => 'Calibri', 'tebal' => true, 'h' => 'center', 'v' => 'bottom']);
        $this->gaya('R1', ['font' => 'Calibri', 'tebal' => true, 'v' => 'bottom']);

        $keterangan = array_filter([
            ($opd = Opd::find($this->filter['opd_id'] ?? null)) ? 'OPD Penanggung Jawab: '.$opd->nama : null,
            isset($this->filter['status_tl']) ? 'Status Tindak Lanjut: '.LaporanBpkRi::PILIHAN_STATUS[$this->filter['status_tl']] : null,
        ]);
        if ($keterangan !== []) {
            $this->gabung('A3:S3', implode(' | ', $keterangan));
            $this->gaya('A3:S3', ['font' => 'Calibri', 'tebal' => true, 'h' => 'center', 'v' => 'bottom']);
        }
    }

    private function kepala(): void
    {
        $this->gaya('A5:S8', ['font' => 'Calibri', 'ukuran' => 8, 'tebal' => true, 'warna' => 'FFFFFF', 'h' => 'center', 'bungkus' => true, 'garis' => true]);

        $this->gabung('A5:A7', 'No');
        $this->gabung('B5:D6', 'Temuan Pemeriksaan');
        $this->gabung('E5:G6', 'Rekomendasi');
        $this->gabung('H5:H7', 'Tindak Lanjut Entitas yang Diperiksa');
        $this->gabung('I5:P5', 'Hasil Pemantauan Tindak Lanjut');
        $this->gabung('Q5:Q7', 'Kesimpulan');
        $this->gabung('R5:R7', 'Nilai Penyerahan aset atau penyetoran uang ke kas negara/daerah');
        $this->gabung('S5:S7', 'OPD Penanggung Jawab');

        foreach (self::LABEL_STATUS as $urutan => $label) {
            $this->gabung($this->kolom(9 + $urutan * 2).'6:'.$this->kolom(10 + $urutan * 2).'6', $label);
        }

        foreach (['B' => 'Judul', 'C' => 'Jml', 'D' => 'Nilai ', 'E' => 'Uraian', 'F' => 'Jml', 'G' => 'Nilai '] as $kolom => $label) {
            $this->tulis("{$kolom}7", $label);
        }
        for ($k = 9; $k <= 16; $k++) {
            $this->tulis($this->kolom($k).'7', $k % 2 ? 'Jml' : 'Nilai ');
        }
        for ($k = 1; $k <= 18; $k++) {
            $this->tulis($this->kolom($k).'8', (string) $k);
        }

        $this->tinggi(6, 39);
    }

    /**
     * @return int Baris data terakhir.
     */
    private function baris(): int
    {
        $baris = self::BARIS_DATA;
        $temuans = $this->isi['temuans'] ?? collect();

        if ($temuans->isEmpty()) {
            $this->gabung("A{$baris}:S{$baris}", '--- Belum Ada Data ---');
            $this->gaya("A{$baris}:S{$baris}", ['h' => 'center', 'garis' => true]);

            return $baris;
        }

        foreach ($temuans->values() as $nomor => $temuan) {
            $rekomendasis = $temuan->rekomendasis->values();
            $rentang = max(1, $rekomendasis->count());
            $awal = $baris;
            $akhir = $baris + $rentang - 1;

            foreach (['A' => (string) ($nomor + 1), 'B' => $temuan->judul_temuan, 'C' => (int) ($temuan->jumlah_temuan ?: 1), 'D' => (float) $temuan->nilai_temuan] as $kolom => $nilai) {
                $this->tulis("{$kolom}{$awal}", $nilai);
                // Seperti acuan, Nilai Temuan (D) tidak digabung: cukup di baris pertama kelompok.
                if ($rentang > 1 && $kolom !== 'D') {
                    $this->sheet->mergeCells("{$kolom}{$awal}:{$kolom}{$akhir}");
                }
            }

            $tinggi = [];
            foreach ($rekomendasis->isEmpty() ? [null] : $rekomendasis as $rekomendasi) {
                if ($rekomendasi) {
                    $this->tulisRekomendasi($baris, $rekomendasi);
                }
                $tinggi[$baris] = max(15, ...array_map(
                    fn (array $kolom): float => $this->tinggiBungkus($kolom[0], $kolom[1]),
                    [[$rekomendasi?->uraian_rekomendasi, 25.33], [$rekomendasi?->tindak_lanjut, 40], [$rekomendasi?->kesimpulan, 20.66], [$this->namaOpd($rekomendasi), 28]],
                ));
                $baris++;
            }

            // Judul temuan pada sel gabungan: tambahkan kekurangan tinggi ke baris terakhir kelompok.
            $kurang = $this->tinggiBungkus($temuan->judul_temuan, 20.66) - array_sum($tinggi);
            if ($kurang > 0) {
                $tinggi[$akhir] += $kurang;
            }
            $this->grupD[] = [$awal, $akhir];
            foreach ($tinggi as $nomorBaris => $nilai) {
                $this->tinggi($nomorBaris, $nilai);
            }
        }

        $akhir = $baris - 1;
        $this->gaya('A'.self::BARIS_DATA.":S{$akhir}", ['h' => 'left', 'bungkus' => true, 'garis' => true]);
        $this->gaya('S'.self::BARIS_DATA.":S{$akhir}", ['h' => 'left', 'v' => 'top', 'bungkus' => true, 'garis' => true]);
        $this->gaya('H'.self::BARIS_DATA.":H{$akhir}", ['h' => 'left', 'v' => 'top', 'bungkus' => true, 'garis' => true]);
        $this->gaya('Q'.self::BARIS_DATA.":Q{$akhir}", ['h' => 'left', 'v' => 'top', 'bungkus' => true, 'garis' => true]);
        foreach ($this->grupD as [$awalGrup, $akhirGrup]) {
            for ($b = $awalGrup; $b < $akhirGrup; $b++) {
                $this->sheet->getStyle("D{$b}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_NONE);
                $this->sheet->getStyle('D'.($b + 1))->getBorders()->getTop()->setBorderStyle(Border::BORDER_NONE);
            }
        }
        foreach (['D', 'G', 'J', 'L', 'N', 'P', 'R'] as $kolom) {
            $this->sheet->getStyle($kolom.self::BARIS_DATA.":{$kolom}{$akhir}")->getNumberFormat()->setFormatCode(self::RUPIAH);
        }

        return $akhir;
    }

    private function tulisRekomendasi(int $baris, LhpBpkRiTemuanRekomendasi $rekomendasi): void
    {
        $this->tulis("E{$baris}", $rekomendasi->uraian_rekomendasi);
        $this->tulis("F{$baris}", (int) ($rekomendasi->jumlah_rekomendasi ?: 1));
        $this->tulis("G{$baris}", (float) $rekomendasi->nilai_rekomendasi);
        $this->tulis("H{$baris}", $rekomendasi->tindak_lanjut);

        foreach (array_values(LaporanBpkRi::hasilPemantauan($rekomendasi)) as $urutan => $hasil) {
            if ($hasil['jml']) {
                $this->tulis($this->kolom(9 + $urutan * 2).$baris, $hasil['jml']);
            }
            if ($hasil['nilai']) {
                $this->tulis($this->kolom(10 + $urutan * 2).$baris, $hasil['nilai']);
            }
        }

        $this->tulis("Q{$baris}", $rekomendasi->kesimpulan);
        if ($rekomendasi->nilaiSetoran()) {
            $this->tulis("R{$baris}", $rekomendasi->nilaiSetoran());
        }
        $this->tulis("S{$baris}", $this->namaOpd($rekomendasi));
    }

    /**
     * OPD rekomendasi, atau OPD LHP bila rekomendasi belum diberi OPD.
     */
    private function namaOpd(?LhpBpkRiTemuanRekomendasi $rekomendasi): ?string
    {
        if (! $rekomendasi) {
            return null;
        }

        return $rekomendasi->opd?->nama ?? $this->isi['lhp']?->opd?->nama;
    }

    private function jumlah(int $akhir): void
    {
        $baris = $akhir + 1;
        $awal = self::BARIS_DATA;

        foreach (['B', 'E', 'H'] as $kolom) {
            $this->tulis("{$kolom}{$baris}", 'Jumlah');
        }
        foreach (['C', 'D', 'F', 'G', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'R'] as $kolom) {
            $this->rumus("{$kolom}{$baris}", "SUM({$kolom}{$awal}:{$kolom}{$akhir})");
        }

        $this->gaya("A{$baris}:S{$baris}", ['h' => 'left', 'bungkus' => true, 'garis' => true]);
        $this->sheet->getStyle("D{$baris}")->getNumberFormat()->setFormatCode(self::RUPIAH);
        $this->sheet->getStyle("G{$baris}")->getNumberFormat()->setFormatCode(self::RUPIAH);
        foreach (['J', 'L', 'N', 'P', 'R'] as $kolom) {
            $this->sheet->getStyle("{$kolom}{$baris}")->getNumberFormat()->setFormatCode(self::ANGKA_DESIMAL);
        }
        $this->sheet->getStyle("A{$baris}:S{$baris}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    /**
     * Perkiraan tinggi baris (pt) untuk teks Times New Roman 10 yang dibungkus per kata,
     * disetel agar mendekati tinggi baris pada file Matriks Pemantauan BPK asli.
     */
    private function tinggiBungkus(?string $teks, float $lebar): float
    {
        $muat = max(1, (int) floor($lebar * 0.9));
        $baris = 0;
        foreach (explode("\n", str_replace("\r", '', (string) $teks)) as $paragraf) {
            $panjang = 0;
            $baris++;
            foreach (explode(' ', $paragraf) as $kata) {
                $kata = mb_strlen($kata);
                if ($panjang === 0) {
                    $panjang = $kata;
                } elseif ($panjang + 1 + $kata <= $muat) {
                    $panjang += 1 + $kata;
                } else {
                    $baris++;
                    $panjang = $kata;
                }
                while ($panjang > $muat) {
                    $baris++;
                    $panjang -= $muat;
                }
            }
        }

        return min(409, max(15, $baris * 13.5 + 2));
    }
}
