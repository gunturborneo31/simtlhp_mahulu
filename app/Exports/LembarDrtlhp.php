<?php

namespace App\Exports;

/**
 * Acuan: sheet "5 Rekap Seluruh Temuan". Dipakai 1.4, 1.5, DRTLHP BPK, dan Rekapitulasi BPK.
 */
class LembarDrtlhp extends LembarAcuan
{
    protected string $font = 'Arial Narrow';

    protected float $ukuran = 10;

    /**
     * @param  array<int, string>  $judul
     * @param  array<int, string>  $kolomAwal
     * @param  array<int, array{0: array<int, string|int>, 1: array<string, mixed>}>  $baris  [isi kolom awal, ringkasan status]
     * @param  array<string, string>  $labelStatus
     */
    public function __construct(
        private array $judul,
        private array $kolomAwal,
        private array $baris,
        private array $labelStatus,
        array $filter,
        array $tandaTangan,
    ) {
        parent::__construct([], $filter, $tandaTangan);
    }

    public function title(): string
    {
        return 'Rekap Seluruh Temuan';
    }

    protected function isi(): void
    {
        $awal = count($this->kolomAwal);
        $akhir = $this->kolom($awal + 12);
        $lebarAwal = ['No.' => 5, 'Tahun' => 10];
        $this->lebarKolom([...array_map(fn (string $label): float => $lebarAwal[$label] ?? 24, $this->kolomAwal), ...array_merge(...array_fill(0, 6, [9, 17]))]);

        foreach ($this->judul as $urutan => $teks) {
            $this->gabung('A'.($urutan + 1).":{$akhir}".($urutan + 1), $teks);
            $this->gaya('A'.($urutan + 1), ['tebal' => true, 'ukuran' => 12, 'h' => 'center', 'v' => 'top']);
        }

        $kepala = ['tebal' => true, 'warna' => self::ABU, 'h' => 'center', 'bungkus' => true, 'garis' => true];
        $this->gaya("A5:{$akhir}9", $kepala);
        foreach ($this->kolomAwal as $urutan => $label) {
            $this->gabung($this->kolom($urutan + 1).'5:'.$this->kolom($urutan + 1).'8', $label);
        }

        foreach (['Temuan', 'Rekomendasi'] as $urutan => $label) {
            $k = $awal + 1 + $urutan * 2;
            $this->gabung($this->kolom($k).'5:'.$this->kolom($k + 1).'5', $label);
            $this->gabung($this->kolom($k).'6:'.$this->kolom($k).'8', 'Jumlah');
            $this->gabung($this->kolom($k + 1).'6:'.$this->kolom($k + 1).'8', 'Nilai');
        }
        $this->gabung($this->kolom($awal + 5)."5:{$akhir}5", 'Status Pemantauan Tindak Lanjut atas Rekomendasi');
        foreach (array_values($this->labelStatus) as $urutan => $label) {
            $k = $awal + 5 + $urutan * 2;
            $this->gabung($this->kolom($k).'6:'.$this->kolom($k + 1).'7', $label);
            $this->tulis($this->kolom($k).'8', 'Jumlah');
            $this->tulis($this->kolom($k + 1).'8', 'Nilai');
        }
        $this->tinggi(6, 20);
        $this->tinggi(7, 20);
        for ($k = 1; $k <= $awal + 12; $k++) {
            $this->tulis($this->kolom($k).'9', $k);
        }
        $this->gaya("A10:{$akhir}10", ['garis' => true]);

        $baris = 11;
        foreach ($this->baris as [$identitas, $ringkas]) {
            $this->gaya("A{$baris}:{$akhir}{$baris}", ['garis' => true, 'v' => 'top', 'bungkus' => true]);
            foreach ($identitas as $urutan => $nilai) {
                $this->tulis($this->kolom($urutan + 1).$baris, $nilai);
            }
            $this->tulisAngka($baris, $awal, [
                [$ringkas['temuan_jumlah'], $ringkas['temuan_nilai']],
                [$ringkas['rekomendasi_jumlah'], $ringkas['rekomendasi_nilai']],
                ...array_map(fn (string $kode): array => [$ringkas['status'][$kode]['jumlah'], $ringkas['status'][$kode]['nilai']], array_keys($this->labelStatus)),
            ]);
            $this->tinggi($baris, 25.5);
            $baris++;
        }

        $barisAkhir = max(11, $baris - 1);
        $baris = $barisAkhir + 1;
        $this->gaya("A{$baris}:{$akhir}{$baris}", ['tebal' => true, 'warna' => self::ABU, 'garis' => true, 'h' => 'center']);
        $awal > 1 ? $this->gabung("A{$baris}:".$this->kolom($awal).$baris, 'TOTAL') : $this->tulis("A{$baris}", 'TOTAL');
        for ($k = $awal + 1; $k <= $awal + 12; $k++) {
            $huruf = $this->kolom($k);
            $this->rumus($huruf.$baris, "SUM({$huruf}11:{$huruf}{$barisAkhir})");
            $this->gaya($huruf.$baris, ['tebal' => true, 'warna' => self::ABU, 'garis' => true, 'h' => 'center', 'format' => ($k - $awal) % 2 ? self::ANGKA : self::ANGKA_DESIMAL]);
        }

        $persen = $baris + 1;
        $this->gaya("A{$persen}:{$akhir}{$persen}", ['tebal' => true, 'garis' => true, 'h' => 'center']);
        $this->gabung(($awal > 1 ? 'B' : 'A').$persen.':'.$this->kolom($awal + 4).$persen, 'PROSENTASE PENYELESAIAN');
        $total = '$'.$this->kolom($awal + 3).'$'.$baris;
        for ($k = $awal + 5; $k <= $awal + 11; $k += 2) {
            $this->sheet->mergeCells($this->kolom($k).$persen.':'.$this->kolom($k + 1).$persen);
            $this->rumus($this->kolom($k).$persen, "IF({$total}=0,0,".$this->kolom($k)."{$baris}/{$total})");
            $this->gaya($this->kolom($k).$persen, ['tebal' => true, 'garis' => true, 'h' => 'center', 'format' => '0.00%']);
        }

        $this->tulisTandaTangan($persen + 3, [$awal + 1, $awal + 4], [$awal + 8, $awal + 12], 'kiri', false);
        $this->cetak([0.7, 0.7, 0.75, 0.75], 5, 9);
    }

    /**
     * @param  array<int, array{0: int, 1: float}>  $pasangan  Pasangan jumlah dan nilai.
     */
    private function tulisAngka(int $baris, int $awal, array $pasangan): void
    {
        foreach ($pasangan as $urutan => [$jumlah, $nilai]) {
            $k = $awal + 1 + $urutan * 2;
            $this->tulis($this->kolom($k).$baris, (int) $jumlah);
            $this->tulis($this->kolom($k + 1).$baris, (float) $nilai);
            $this->gaya($this->kolom($k).$baris, ['garis' => true, 'h' => 'center', 'v' => 'top']);
            $this->gaya($this->kolom($k + 1).$baris, ['garis' => true, 'h' => 'center', 'v' => 'top', 'format' => self::ANGKA_DESIMAL]);
        }
    }
}
