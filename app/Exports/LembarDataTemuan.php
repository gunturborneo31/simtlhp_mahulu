<?php

namespace App\Exports;

/**
 * Acuan: sheet "4 DATA TEMUAN" (laporan 1.6). Nilai Temuan per jenis kerugian sama dengan
 * nilai rekomendasi, seperti rumus pada acuan; selisih dengan Nilai Temuan LHP ditulis sebagai catatan.
 */
class LembarDataTemuan extends LembarAcuan
{
    private const KERUGIAN = ['negara' => 'KERUGIAN NEGARA', 'daerah' => 'KERUGIAN DAERAH', 'kampung' => 'KERUGIAN KAMPUNG'];

    public function title(): string
    {
        return 'DATA TEMUAN';
    }

    protected function isi(): void
    {
        $status = ['selesai' => 'SELESAI', 'proses' => 'DALAM PROSES', 'belum' => 'BELUM'];
        if ($this->data['total']['tddas_jumlah'] > 0) {
            $status['tddas'] = 'TDDAS';
        }

        $kelompok = [['temuan', 'TEMUAN'], ['rekomendasi', 'REKOMENDASI'], ...array_map(null, array_keys($status), array_values($status))];
        $jumlahKolom = 3 + count($kelompok) * 4;
        $akhir = $this->kolom($jumlahKolom);
        $this->lebarKolom([5, 34, 14, ...array_merge(...array_fill(0, count($kelompok), [14, 20, 20, 20]))]);

        foreach (['MATRIKS HASIL PEMERIKSAAN '.(isset($this->filter['tahun']) ? 'TAHUN '.$this->filter['tahun'] : 'SEMUA TAHUN'), 'INSPEKTORAT KABUPATEN MAHAKAM ULU'] as $urutan => $teks) {
            $this->gabung('A'.($urutan + 1).":{$akhir}".($urutan + 1), $teks);
            $this->gaya('A'.($urutan + 1), ['tebal' => true, 'ukuran' => 14, 'h' => 'center', 'v' => 'bottom']);
            $this->tinggi($urutan + 1, 18);
        }

        $kepala = ['tebal' => true, 'warna' => self::HIJAU_MUDA, 'h' => 'center', 'bungkus' => true, 'garis' => true];
        $this->gaya("A4:{$akhir}5", $kepala);
        foreach (['NO', 'JENIS PEMERIKSAAN', 'JUMLAH OBYEK PEMERIKSAAN'] as $urutan => $label) {
            $this->gabung($this->kolom($urutan + 1).'4:'.$this->kolom($urutan + 1).'5', $label);
        }
        foreach ($kelompok as $urutan => [, $label]) {
            $k = 4 + $urutan * 4;
            $this->gabung($this->kolom($k).'4:'.$this->kolom($k).'5', "JUMLAH {$label}");
            $this->gabung($this->kolom($k + 1).'4:'.$this->kolom($k + 3).'4', "NILAI {$label}");
            foreach (array_values(self::KERUGIAN) as $i => $kerugian) {
                $this->tulis($this->kolom($k + 1 + $i).'5', $kerugian);
            }
        }
        $this->tinggi(4, 30);
        $this->tinggi(5, 30);

        $baris = 6;
        foreach ($this->data['baris'] as $urutan => $isi) {
            $ringkas = $isi['ringkas'];
            $this->gaya("A{$baris}:{$akhir}{$baris}", ['garis' => true, 'h' => 'center', 'bungkus' => true]);
            $this->tulis("A{$baris}", $urutan + 1);
            $this->tulis("B{$baris}", str_replace('REGULER/RUTIN', 'REGULER', self::namaPemeriksaan($isi['jenis']->name)));
            $this->tulis("C{$baris}", $ringkas['obyek']);
            foreach ($kelompok as $g => [$kunci]) {
                $k = 4 + $g * 4;
                $nilai = $kunci === 'temuan' ? $ringkas['rekomendasi_nilai'] : $ringkas["{$kunci}_nilai"];
                $this->tulis($this->kolom($k).$baris, $ringkas["{$kunci}_jumlah"]);
                foreach (array_keys(self::KERUGIAN) as $i => $jenis) {
                    $this->tulis($this->kolom($k + 1 + $i).$baris, $nilai[$jenis]);
                    $this->gaya($this->kolom($k + 1 + $i).$baris, ['garis' => true, 'h' => 'center', 'format' => self::ANGKA_DESIMAL]);
                }
            }
            $this->tinggi($baris, 30);
            $baris++;
        }

        $this->gaya("A{$baris}:{$akhir}{$baris}", ['tebal' => true, 'warna' => self::HIJAU_MUDA, 'garis' => true, 'h' => 'center']);
        $this->gabung("A{$baris}:B{$baris}", 'TOTAL');
        for ($k = 3; $k <= $jumlahKolom; $k++) {
            $huruf = $this->kolom($k);
            $this->rumus($huruf.$baris, "SUM({$huruf}6:{$huruf}".($baris - 1).')');
            $this->gaya($huruf.$baris, ['tebal' => true, 'warna' => self::HIJAU_MUDA, 'garis' => true, 'h' => 'center', 'format' => $k === 3 || ($k - 4) % 4 === 0 ? self::ANGKA : self::ANGKA_DESIMAL]);
        }
        $this->tinggi($baris, 30);

        $selisih = $this->data['total']['temuan_nilai'] - array_sum($this->data['total']['rekomendasi_nilai']);
        if (abs($selisih) >= 1) {
            $this->tulis('A'.($baris + 1), 'Catatan: Nilai Temuan menurut LHP Rp '.number_format($this->data['total']['temuan_nilai'], 0, ',', '.').'; selisih Rp '.number_format($selisih, 0, ',', '.').' belum dirinci per jenis kerugian (data TPGR).');
        }

        $this->tulisTandaTangan($baris + 3, [2, 4], [$jumlahKolom - 3, $jumlahKolom]);
        $this->cetak([0.3, 0.3, 0.5, 0.5], 4, 5);
    }
}
