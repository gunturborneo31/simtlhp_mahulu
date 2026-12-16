<?php

namespace App\Exports;

/**
 * Acuan: sheet "2 REKAP TL I", lembar kedua unduhan laporan 1.7.
 * Kiri: jumlah temuan per kode dan status. Kanan: jumlah rekomendasi per kode dan status.
 */
class LembarRekapTindakLanjut extends LembarAcuan
{
    public function title(): string
    {
        return 'REKAP TL';
    }

    protected function isi(): void
    {
        $status = ['S' => 'SELESAI', 'DP' => 'DALAM PROSES', 'B' => 'BELUM'];
        $rinci = $this->data['total']['rinci'];
        if ($this->data['total']['tindak_lanjut']['TDDAS'] > 0 || array_sum($rinci['temuan']['TDDAS']) > 0) {
            $status['TDDAS'] = 'TDDAS';
        }

        $lebar = [4.5, 34, 6.7];
        $kolom = [];
        $grupKepala = [];
        $k = 4;
        foreach ($this->data['kodeTemuan'] as $kodeKelompok => $kelompok) {
            $awalKelompok = $k;
            foreach ($status as $kodeStatus => $label) {
                $awal = $k;
                foreach ($kelompok['sub']->keys() as $sub) {
                    $kolom[$k] = ['label' => (string) $sub, 'ambil' => fn (array $r) => $r['temuan'][$kodeStatus][$sub] ?? 0, 'nilai' => false];
                    $lebar[] = 5.8;
                    $k++;
                }
                $kolom[$k] = ['label' => 'NILAI', 'ambil' => fn (array $r) => $r['nilai_temuan'][$kodeStatus][$kodeKelompok] ?? 0, 'nilai' => true];
                $lebar[] = 20;
                $grupKepala[] = [9, $awal, $k++, $label];
            }
            $grupKepala[] = [8, $awalKelompok, $k - 1, LembarRekapTemuan::NAMA_KELOMPOK[$kodeKelompok] ?? mb_strtoupper($kelompok['deskripsi'])];
        }
        $akhirTemuan = $k - 1;
        foreach ($status as $kodeStatus => $label) {
            $awal = $k;
            foreach ($this->data['kodeRekomendasi'] as $id => $kode) {
                $kolom[$k] = ['label' => ltrim((string) $kode, '0') ?: '0', 'ambil' => fn (array $r) => $r['rekomendasi'][$kodeStatus][$id] ?? 0, 'nilai' => false];
                $lebar[] = 5.5;
                $k++;
            }
            $kolom[$k] = ['label' => 'NILAI', 'ambil' => fn (array $r) => $r['nilai_rekomendasi'][$kodeStatus] ?? 0, 'nilai' => true];
            $lebar[] = 20;
            $grupKepala[] = [9, $awal, $k++, ['S' => 'S', 'DP' => 'D', 'B' => 'B', 'TDDAS' => 'TDDAS'][$kodeStatus]];
        }
        $kAkhir = $k - 1;
        $akhir = $this->kolom($kAkhir);
        $this->lebarKolom($lebar);

        $this->gabung("A2:{$akhir}2", 'REKAPITULASI TEMUAN, REKOMENDASI DAN TINDAK LANJUT PEMERIKSAAN');
        $this->gaya('A2', ['ukuran' => 18, 'h' => 'center', 'v' => 'bottom']);
        $this->tinggi(2, 23.3);
        $this->tulisInstansi(3, ['S', 'X', 'Y']);

        $this->gaya("A7:{$akhir}10", ['tebal' => true, 'h' => 'center', 'garis' => true, 'bungkus' => true]);
        foreach (['NO', 'OBYEK PEMERIKSAAN', 'LHP'] as $i => $label) {
            $this->gabung($this->kolom($i + 1).'7:'.$this->kolom($i + 1).'10', $label);
        }
        if ($akhirTemuan >= 4) {
            $this->gabung('D7:'.$this->kolom($akhirTemuan).'7', 'TINDAK LANJUT');
        }
        $this->gabung($this->kolom($akhirTemuan + 1)."7:{$akhir}8", 'TINDAK LANJUT');
        foreach ($grupKepala as [$b, $a, $z, $label]) {
            $this->gabung($this->kolom($a).$b.':'.$this->kolom($z).$b, $label);
        }
        foreach ($kolom as $nomor => $isi) {
            $this->tulis($this->kolom($nomor).'10', $isi['label']);
        }

        $baris = 11;
        foreach ($this->data['grup']->flatMap(fn (array $grup) => $grup['baris']->map(fn (array $baris): array => [...$baris, 'kode' => self::kodePemeriksaan($grup['jenis']->name)]))->values() as $nomor => $isi) {
            $this->gaya("A{$baris}:{$akhir}{$baris}", ['garis' => true, 'h' => 'center', 'format' => self::ANGKA]);
            $this->tulis("A{$baris}", $nomor + 1);
            $this->tulis("B{$baris}", mb_strtoupper($isi['opd']?->nama ?? '-'));
            $this->gaya("B{$baris}", ['garis' => true, 'bungkus' => true]);
            $this->tinggi($baris, $this->tinggiTeks($isi['opd']?->nama, 30, 15));
            $this->tulis("C{$baris}", $isi['kode']);
            foreach ($kolom as $k => $sel) {
                $this->tulis($this->kolom($k).$baris, ($sel['ambil'])($isi['rinci']) ?: null);
            }
            $baris++;
        }

        $this->gaya("A{$baris}:{$akhir}{$baris}", ['tebal' => true, 'warna' => self::HIJAU, 'garis' => true, 'h' => 'center', 'format' => self::ANGKA]);
        $this->gabung("A{$baris}:C{$baris}", 'JUMLAH');
        for ($k = 4; $k <= $kAkhir; $k++) {
            $huruf = $this->kolom($k);
            $this->rumus($huruf.$baris, $baris > 11 ? "SUM({$huruf}11:{$huruf}".($baris - 1).')' : '0');
        }

        $this->tulisTandaTangan($baris + 2, [2, 3], [max(6, $kAkhir - 11), $kAkhir]);
        $this->cetak([0, 0, 0.2, 0.2], 7, 10);
        $this->sheet->freezePane('D11');
    }
}
