<?php

namespace App\Exports;

/**
 * Acuan: sheet "1 REKAP TEMUAN REKOMENDASI I" (laporan 1.7).
 * Kolom TDDAS hanya muncul bila ada datanya; acuan hanya memuat S, D, dan B.
 */
class LembarRekapTemuan extends LembarAcuan
{
    public const NAMA_KELOMPOK = ['1' => 'KEPATUHAN', '2' => 'PENGENDALIAN INTERN', '3' => '3 E'];

    public function title(): string
    {
        return 'REKAP TEMUAN REKOMENDASI';
    }

    protected function isi(): void
    {
        $sub = $this->data['kodeTemuan']->flatMap(fn (array $kelompok) => $kelompok['sub'])->keys()->all();
        $rekomendasi = $this->data['kodeRekomendasi']->all();
        $status = ['S' => 'S', 'DP' => 'D', 'B' => 'B'] + ($this->data['total']['tindak_lanjut']['TDDAS'] > 0 ? ['TDDAS' => 'TDDAS'] : []);

        $kTemuan = 4;
        $kJumlahTemuan = $kTemuan + max(1, count($sub));
        $kRekomendasi = $kJumlahTemuan + 1;
        $kJumlahRekomendasi = $kRekomendasi + max(1, count($rekomendasi));
        $kStatus = $kJumlahRekomendasi + 1;
        $kAkhir = $kStatus + count($status) - 1;
        $akhir = $this->kolom($kAkhir);
        $this->lebarKolom([4.5, 34, 6.7, ...array_fill(0, $kJumlahTemuan - $kTemuan, 6), 9, ...array_fill(0, $kJumlahRekomendasi - $kRekomendasi, 4.8), 14, ...array_fill(0, count($status), 7)]);

        $this->gabung("A2:{$akhir}2", 'REKAPITULASI TEMUAN, REKOMENDASI DAN TINDAK LANJUT PEMERIKSAAN');
        $this->gaya('A2', ['ukuran' => 18, 'h' => 'center', 'v' => 'bottom']);
        $this->tinggi(2, 23.3);
        $this->tulisInstansi(3, ['D', 'K', 'L']);

        $this->gaya("A7:{$akhir}10", ['tebal' => true, 'h' => 'center', 'bungkus' => true, 'garis' => true]);
        foreach (['NO', 'OBYEK PEMERIKSAAN', 'LHP'] as $urutan => $label) {
            $this->gabung($this->kolom($urutan + 1).'7:'.$this->kolom($urutan + 1).'10', $label);
        }
        $this->gabung($this->kolom($kTemuan).'7:'.$this->kolom($kJumlahTemuan - 1).'7', 'KODE TEMUAN');
        $k = $kTemuan;
        foreach ($this->data['kodeTemuan'] as $kode => $kelompok) {
            $this->gabung($this->kolom($k).'8:'.$this->kolom($k + $kelompok['sub']->count() - 1).'9', self::NAMA_KELOMPOK[$kode] ?? mb_strtoupper($kelompok['deskripsi']));
            $k += $kelompok['sub']->count();
        }
        foreach ($sub as $i => $kode) {
            $this->tulis($this->kolom($kTemuan + $i).'10', (string) $kode);
        }
        $this->gabung($this->kolom($kJumlahTemuan).'7:'.$this->kolom($kJumlahTemuan).'10', 'Jumlah Temuan');
        $this->gabung($this->kolom($kRekomendasi).'7:'.$this->kolom($kJumlahRekomendasi - 1).'9', 'KODE REKOMENDASI');
        foreach (array_values($rekomendasi) as $i => $kode) {
            $this->tulis($this->kolom($kRekomendasi + $i).'10', ltrim((string) $kode, '0') ?: '0');
        }
        $this->gabung($this->kolom($kJumlahRekomendasi).'7:'.$this->kolom($kJumlahRekomendasi).'10', 'Jumlah Rekomendasi');
        $this->gabung($this->kolom($kStatus)."7:{$akhir}9", 'TINDAK LANJUT');
        foreach (array_values($status) as $i => $label) {
            $this->tulis($this->kolom($kStatus + $i).'10', $label);
        }

        $baris = 11;
        $barisJumlah = [];
        $huruf = [];
        foreach ($this->data['grup']->filter(fn (array $grup): bool => $grup['baris']->isNotEmpty())->values() as $urutan => $grup) {
            $kode = $this->kolom($urutan + 1);
            $huruf[] = $kode;
            $this->gaya("A{$baris}:{$akhir}{$baris}", ['tebal' => true, 'warna' => self::HIJAU_MUDA, 'garis' => true, 'bungkus' => true]);
            $this->tulis("A{$baris}", $kode);
            $this->tulis("B{$baris}", ['Audit Kinerja/Reguler/Rutin' => 'Pemeriksaan Kinerja/Reguler/Ketaatan', 'PDTT/Terpadu' => 'PEMERIKSAAN DENGAN TUJUAN TERTENTU'][$grup['jenis']->name] ?? self::namaPemeriksaan($grup['jenis']->name));
            $this->tinggi($baris, 33);
            $awal = ++$baris;

            foreach ($grup['baris'] as $nomor => $isi) {
                $this->gaya("A{$baris}:{$akhir}{$baris}", ['garis' => true, 'h' => 'center']);
                $this->tulis("A{$baris}", $nomor + 1);
                $this->tulis("B{$baris}", mb_strtoupper($isi['opd']?->nama ?? '-'));
                $this->gaya("B{$baris}", ['garis' => true, 'bungkus' => true]);
                $this->tinggi($baris, $this->tinggiTeks($isi['opd']?->nama, 30, 15));
                $this->tulis("C{$baris}", self::kodePemeriksaan($grup['jenis']->name));
                foreach ($sub as $i => $kodeSub) {
                    $this->tulis($this->kolom($kTemuan + $i).$baris, $isi['temuan'][$kodeSub] ?: null);
                }
                foreach (array_keys($rekomendasi) as $i => $id) {
                    $this->tulis($this->kolom($kRekomendasi + $i).$baris, $isi['rekomendasi'][$id] ?: null);
                }
                foreach (array_keys($status) as $i => $kodeStatus) {
                    $this->tulis($this->kolom($kStatus + $i).$baris, $isi['tindak_lanjut'][$kodeStatus]);
                }
                $this->tulis($this->kolom($kJumlahTemuan).$baris, $isi['jumlah_temuan']);
                $this->tulis($this->kolom($kJumlahRekomendasi).$baris, $isi['jumlah_rekomendasi']);
                $baris++;
            }

            $this->barisJumlah($baris, $kAkhir, "Jumlah Tabel {$kode}", self::HIJAU, fn (string $kolom): string => "SUM({$kolom}{$awal}:{$kolom}".($baris - 1).')');
            $barisJumlah[] = $baris++;
        }

        if ($barisJumlah === []) {
            $this->gabung("A{$baris}:{$akhir}{$baris}", '--- Belum Ada Data ----');
            $this->gaya("A{$baris}:{$akhir}{$baris}", ['garis' => true, 'h' => 'center']);
        } else {
            $this->barisJumlah($baris, $kAkhir, 'Jumlah  TABEL '.implode('+', $huruf), self::UNGU, fn (string $kolom): string => implode('+', array_map(fn (int $b): string => $kolom.$b, $barisJumlah)));
        }

        $this->tulisTandaTangan($baris + 2, [2, 3], [max(6, $kAkhir - 11), $kAkhir]);
        $this->cetak([0.71, 0.2, 0.25, 0.2], 7, 10);
    }

    private function barisJumlah(int $baris, int $kAkhir, string $label, string $warna, callable $rumus): void
    {
        $akhir = $this->kolom($kAkhir);
        $this->gaya("A{$baris}:{$akhir}{$baris}", ['tebal' => true, 'warna' => $warna, 'garis' => true, 'h' => 'center']);
        $this->gabung("A{$baris}:C{$baris}", $label);
        for ($k = 4; $k <= $kAkhir; $k++) {
            $this->rumus($this->kolom($k).$baris, $rumus($this->kolom($k)));
        }
        $this->tinggi($baris, 25.1);
    }
}
