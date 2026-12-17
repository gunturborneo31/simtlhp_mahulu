<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

/**
 * Acuan: "Matrik Temuan.xlsx" (laporan 1.2). Satu lembar untuk satu LHP, lengkap dengan kop dan lambang.
 */
class LembarMatrikTemuan extends LembarAcuan
{
    protected string $font = 'Arial Narrow';

    protected float $ukuran = 10;

    /**
     * @param  array<string, mixed>|null  $grup  Satu LHP beserta temuannya; null bila tidak ada data.
     * @param  array<string, string>  $labelStatus
     */
    public function __construct(
        private ?array $grup,
        private string $judul,
        private array $labelStatus,
        array $filter,
        array $tandaTangan,
    ) {
        parent::__construct([], $filter, $tandaTangan);
    }

    public function title(): string
    {
        return $this->judul;
    }

    protected function isi(): void
    {
        $this->lebarKolom([4, 25, 3.5, 36.5, 9.8, 20, 2.7, 24.5, 5.5, 11.5, 17.7, 3, 25.5, 14.5, 14, 14, 26.9]);
        $this->kop();
        $this->keterangan();
        $this->kepala();

        $baris = 21;
        if ($this->grup === null) {
            $this->gabung('A21:Q21', '--- Belum Ada Data ----');
            $this->gaya('A21:Q21', ['garis' => true, 'h' => 'center']);
        } else {
            foreach ($this->grup['temuan'] as $urutan => $temuan) {
                $baris = $this->satuTemuan($baris, $urutan + 1, $temuan);
            }
            $akhir = $baris - 1;
            $this->identitasLhp();
            $this->sheet->getStyle("A{$akhir}:Q{$akhir}")->getBorders()->getBottom()->setBorderStyle('thin');
        }

        $this->tulisTandaTangan($baris + 2, [2, 4], [13, 16]);
        $this->cetak([0.16, 0.22, 0.29, 0.28], 16, 20);
    }

    private function kop(): void
    {
        $isi = [
            1 => ['PEMERINTAH KABUPATEN MAHAKAM ULU', 16, 25.1],
            2 => ['I N S P E K T O R A T', 24, 28],
            3 => ['Jalan Bang Djuk RT. X Kampung Ujoh Bilang Kecamatan Long Bagun', 12, 25.1],
            4 => ['UJOH BILANG', 16, 25.1],
        ];
        foreach ($isi as $baris => [$teks, $ukuran, $tinggi]) {
            $this->gabung("B{$baris}:Q{$baris}", $teks);
            $this->gaya("B{$baris}:Q{$baris}", ['tebal' => true, 'ukuran' => $ukuran, 'h' => 'center']);
            $this->tinggi($baris, $tinggi);
        }
        $this->gabung('A5:Q5', 'DAFTAR TEMUAN DAN TINDAK LANJUT HASIL PEMERIKSAAN');
        $this->gaya('A5:Q5', ['tebal' => true, 'ukuran' => 18, 'h' => 'center', 'v' => 'bottom']);
        $this->tinggi(5, 22.9);
        $this->sheet->getStyle('A4:Q4')->getBorders()->getBottom()->setBorderStyle('medium');

        $lambang = resource_path('images/lambang-mahulu.jpeg');
        if (is_file($lambang)) {
            $gambar = new Drawing;
            $gambar->setName('Lambang Mahakam Ulu')->setPath($lambang)->setCoordinates('A1')->setOffsetX(4)->setOffsetY(4)->setHeight(115);
            $gambar->setWorksheet($this->sheet);
        }
    }

    private function keterangan(): void
    {
        $this->tulisInstansi(7, ['F', 'I', 'J']);

        $lhp = $this->grup['lhp'] ?? null;
        $isi = [
            ...(preg_match('/REG\.(I+)\b/i', (string) $lhp?->nomor_lhp, $reguler) ? ['REGULER' => strtoupper($reguler[1])] : ['JENIS PENGAWASAN' => mb_strtoupper($lhp?->jenisPengawasan?->name ?? '-')]),
            'KECAMATAN' => mb_strtoupper($lhp?->opd?->kecamatan ?: '-'),
            'OBYEK PEMERIKSAAN' => mb_strtoupper($lhp?->opd?->nama ?? '-'),
            'ANGGARAN YANG DIAWASI' => (float) ($lhp?->pagu_anggaran ?? 0),
        ];
        $baris = 11;
        foreach ($isi as $label => $nilai) {
            $this->tulis("A{$baris}", $label);
            $this->tulis("G{$baris}", ':');
            $this->gaya("A{$baris}:G{$baris}", ['tebal' => true]);
            $this->gaya("G{$baris}", ['tebal' => true, 'h' => 'center']);
            $this->tulis("H{$baris}", $nilai);
            $this->gaya("H{$baris}", ['tebal' => true, 'h' => 'left', 'format' => is_float($nilai) ? '"Rp"#,##0.00' : '@']);
            $baris++;
        }
    }

    private function kepala(): void
    {
        $this->gaya('A16:Q20', ['tebal' => true, 'h' => 'center', 'bungkus' => true, 'garis' => true]);
        $this->gabung('A16:A19', 'NO');
        $this->tulis('B16', 'BIDANG');
        $this->gabung('B17:B18', 'NOMOR DAN');
        $this->tulis('B19', 'TANGGAL LHP');
        $this->gabung('C16:D19', 'TEMUAN');
        $this->gabung('E16:E17', 'KODE');
        $this->gabung('E18:E19', 'Temuan');
        $this->gabung('F16:F19', 'NILAI');
        $this->gabung('G16:I17', 'REKOMENDASI');
        $this->gabung('G18:I19', '(URAIAN RINGKASAN)');
        $this->gabung('J16:J17', 'KODE');
        $this->gabung('J18:J19', 'Rekomendasi');
        $this->gabung('K16:K19', 'NILAI Rekomendasi');
        $this->gabung('L16:M19', 'TINDAK LANJUT ENTITAS YANG DIPERIKSA');
        $this->gabung('N16:N19', 'STATUS TINDAKLANJUT');
        $this->gabung('O16:O19', 'NILAI YANG SESUAI');
        $this->gabung('P16:P19', 'NILAI YANG BELUM SELESAI');
        $this->gabung('Q16:Q19', 'Dokumen Bahan Tindaklanjut yang harus ada');

        foreach (['A20' => '1', 'B20' => '2', 'C20:D20' => '3', 'E20' => '4', 'F20' => '5', 'G20:I20' => '6', 'J20' => '7', 'K20' => '8', 'L20:M20' => '9', 'N20' => '10', 'O20' => '11', 'P20' => '12=8-11', 'Q20' => '13'] as $sel => $nomor) {
            str_contains($sel, ':') ? $this->gabung($sel, $nomor) : $this->tulis($sel, $nomor);
        }
    }

    /**
     * Baris judul temuan, satu baris per rekomendasi, lalu baris kosong pemisah.
     *
     * @param  array<string, mixed>  $temuan
     */
    private function satuTemuan(int $baris, int $nomor, array $temuan): int
    {
        $lhp = $temuan['temuan'];
        $rekomendasi = $temuan['rekomendasi'];
        $jumlah = max(1, $rekomendasi->count());
        $isiAwal = $baris + 1;
        $isiAkhir = $baris + $jumlah;

        $this->gaya("A{$baris}:Q".($isiAkhir + 1), []);
        foreach (['A', 'B', 'C:D', 'E', 'F', 'G:I', 'J', 'K', 'L:M', 'N', 'O', 'P', 'Q'] as $kolom) {
            [$awal, $akhir] = array_pad(explode(':', $kolom), 2, $kolom);
            $garis = $this->sheet->getStyle("{$awal}{$baris}:{$akhir}".($isiAkhir + 1))->getBorders();
            $garis->getLeft()->setBorderStyle('thin');
            $garis->getRight()->setBorderStyle('thin');
        }

        $this->tulis("C{$baris}", "{$nomor}.");
        $this->tulis("D{$baris}", $lhp->judul_temuan);
        $this->tulis("E{$baris}", preg_replace('/\.00$/', '', (string) $lhp->temuan?->kode_lengkap));
        $this->tulis("F{$baris}", (float) $lhp->nilai_temuan ?: null);
        $this->tulis("G{$baris}", 'Direkomendasikan :');
        $this->gayaIsi("C{$baris}:E{$baris}", ['tebal' => true, 'h' => 'left']);
        $this->gayaIsi("F{$baris}", ['format' => self::ANGKA_DESIMAL]);
        $this->gayaIsi("G{$baris}", ['tebal' => true, 'bungkus' => false]);
        $this->tinggi($baris, $this->tinggiTeks($lhp->judul_temuan, 33));

        if ($jumlah > 1) {
            $this->sheet->mergeCells("D{$isiAwal}:D{$isiAkhir}");
        }
        $this->tulis("D{$isiAwal}", $lhp->uraian_ringkas_penyebab);
        $this->gayaIsi("D{$isiAwal}", ['h' => 'justify']);

        $tindakLanjut = $temuan['tindak_lanjut']->map(fn (array $item, int $i): string => $temuan['tindak_lanjut']->count() > 1 ? ($i + 1).". {$item['teks']}" : $item['teks'])->implode("\n");
        $this->gabung("L{$isiAwal}:M{$isiAkhir}", $tindakLanjut ?: '-');
        $this->gayaIsi("L{$isiAwal}", ['h' => 'left']);
        $minimal = max($this->tinggiTeks($lhp->uraian_ringkas_penyebab, 36), $this->tinggiTeks($tindakLanjut, 27)) / $jumlah;

        foreach ($rekomendasi as $i => $isi) {
            $b = $isiAwal + $i;
            $model = $isi['rekomendasi'];
            $kode = $model->jenisStatus?->kode_status;
            $uraian = ($jumlah > 1 ? ($i + 1).'. ' : '').$model->uraian_rekomendasi;
            $this->gabung("G{$b}:I{$b}", $uraian);
            $this->gayaIsi("G{$b}", ['h' => 'justify']);
            $this->tulis("J{$b}", $model->rekomendasi?->kode_rekomendasi);
            $this->gayaIsi("J{$b}", ['h' => 'center']);
            $this->tulis("K{$b}", $isi['nilai']);
            $this->tulis("N{$b}", $kode ? ($kode === 'B' ? 'Belum Selesai' : ($this->labelStatus[$kode] ?? $kode)) : '-');
            $this->gayaIsi("N{$b}", ['tebal' => true, 'h' => 'center']);
            $this->tulis("O{$b}", $isi['sesuai']);
            $this->rumus("P{$b}", "K{$b}-O{$b}");
            $this->gayaIsi("K{$b}", ['format' => self::ANGKA_DESIMAL]);
            $this->gayaIsi("O{$b}:P{$b}", ['format' => self::ANGKA_DESIMAL]);
            $this->tulis("Q{$b}", $model->dokumen_bahan_tl ?: '-');
            $this->gayaIsi("Q{$b}", ['h' => 'center']);
            $this->tinggi($b, max(30, $minimal, $this->tinggiTeks($uraian, 32), $this->tinggiTeks($model->dokumen_bahan_tl, 26)));
        }

        if ($rekomendasi->isEmpty()) {
            $this->gabung("G{$isiAwal}:I{$isiAwal}", '-');
            $this->tinggi($isiAwal, max(30, $minimal));
        }

        return $isiAkhir + 2;
    }

    private function identitasLhp(): void
    {
        $lhp = $this->grup['lhp'];
        $this->tulis('A21', '1');
        $this->gayaIsi('A21', ['h' => 'center']);
        foreach ([$lhp->bidangWilayahKerja?->name, $lhp->nomor_lhp."\n".mb_strtoupper($lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y'))] as $i => $teks) {
            $this->tulis('B'.(21 + $i), $teks);
            $this->gayaIsi('B'.(21 + $i), ['h' => 'center']);
        }
        $this->tinggi(22, max(42, $this->sheet->getRowDimension(22)->getRowHeight()));
    }

    /**
     * Gaya isi tanpa mengubah garis tepi yang sudah dibuat.
     *
     * @param  array<string, mixed>  $opsi
     */
    private function gayaIsi(string $rentang, array $opsi): void
    {
        $this->gaya($rentang, ['v' => 'top', 'bungkus' => true, ...$opsi]);
    }
}
