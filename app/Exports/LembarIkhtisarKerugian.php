<?php

namespace App\Exports;

use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratTemuan;

/**
 * Acuan: sheet "3 rekap 01 I" — Ikhtisar Kerugian Negara/Daerah (01), laporan 1.3.
 */
class LembarIkhtisarKerugian extends LembarAcuan
{
    protected string $font = 'Arial Narrow';

    /** Kolom nilai, ditarik, sisa per jenis kerugian. */
    private const KOLOM = ['negara' => ['E', 'F', 'H'], 'daerah' => ['I', 'J', 'K'], 'kampung' => ['L', 'M', 'N'], 'gabungan' => ['O', 'P', 'Q']];

    public function title(): string
    {
        return 'rekap 01';
    }

    protected function isi(): void
    {
        $this->lebarKolom([4.5, 46, 34.2, 40, 15, 15.5, 3.6, 16.7, 17.3, 15.5, 15.5, 17.2, 16.5, 17, 18.3, 18, 18]);
        $this->gabung('A2:Q2', 'IKHTISAR KERUGIAN NEGARA/DAERAH (01)');
        $this->gaya('A2', ['tebal' => true, 'ukuran' => 18, 'h' => 'center', 'v' => 'bottom']);
        $this->tinggi(2, 22.9);
        $this->tulisInstansi(4, ['E', 'G', 'H']);
        $this->kepala();

        $baris = 11;
        $barisJumlah = [];
        $huruf = [];
        // Seperti acuan: hanya temuan yang memiliki data kerugian (TPGR), berurutan menurut input.
        $grupTerisi = $this->data['grup']
            ->map(fn (array $grup): array => [...$grup, 'lhps' => $grup['lhps']->filter(fn (array $item): bool => $item['tpgr']->isNotEmpty())->sortBy(fn (array $item): string => sprintf('%010d-%010d', $item['lhp']->id, $item['temuan']->id))->values()])
            ->filter(fn (array $grup): bool => $grup['lhps']->isNotEmpty())
            ->values();

        foreach ($grupTerisi as $urutan => $grup) {
            $kode = $this->kolom($urutan + 1);
            $huruf[] = $kode;
            $this->gaya("A{$baris}:Q{$baris}", ['tebal' => true, 'warna' => self::MERAH_MUDA, 'garis' => true]);
            $this->tulis("A{$baris}", "{$kode}.");
            $this->tulis("B{$baris}", str_replace('REGULER/RUTIN', 'REGULER', self::namaPemeriksaan($grup['jenis']->name)));
            $this->tinggi($baris, 25.1);
            $awal = ++$baris;

            foreach ($grup['lhps']->groupBy(fn (array $item): int => $item['lhp']->id)->values() as $nomor => $lhps) {
                $baris = $this->satuLhp($baris, $nomor + 1, $lhps->all());
            }

            $this->barisJumlah($baris, "JUMLAH TABEL {$kode}", fn (string $kolom): string => "SUM({$kolom}{$awal}:{$kolom}".($baris - 1).')');
            $barisJumlah[] = $baris++;
        }

        if ($barisJumlah === []) {
            $this->gabung("A{$baris}:Q{$baris}", '--- Belum Ada Data ----');
            $this->gaya("A{$baris}:Q{$baris}", ['garis' => true, 'h' => 'center']);
        } else {
            $this->barisJumlah($baris, 'GRAND TOTAL TABEL '.implode('+', $huruf), fn (string $kolom): string => implode('+', array_map(fn (int $b): string => $kolom.$b, $barisJumlah)));
        }

        $this->tulisTandaTangan($baris + 3, [2, 2], [14, 17]);
        $this->cetak([0.12, 0.12, 0.16, 0.16], 8, 10);
    }

    private function kepala(): void
    {
        $this->gaya('A8:Q10', ['tebal' => true, 'h' => 'center', 'bungkus' => true, 'samping' => true]);
        foreach (['A' => 'NO', 'B' => 'NO & TGL LHP', 'D' => 'Nama Penanggungjawab'] as $kolom => $label) {
            $this->gabung("{$kolom}8:{$kolom}10", $label);
        }
        $this->gabung('C8:C9', 'MASALAH DAN PELAKU');
        $this->tulis('C10', '(URAIAN RINGKAS)');
        foreach (['E8:H8' => 'NEGARA', 'I8:K8' => 'DAERAH', 'L8:N8' => 'KAMPUNG', 'O8:Q8' => 'NEGARA + DAERAH+KAMPUNG'] as $rentang => $label) {
            $this->gabung($rentang, "KERUGIAN KEPADA {$label}");
        }
        foreach (self::KOLOM as $jenis => $kolom) {
            foreach ($jenis === 'daerah' ? ['NILAI REKOMENDASI', 'SELESAI', 'SISA'] : ['NILAI', 'DITARIK', 'SISA'] as $i => $label) {
                $this->tulis($kolom[$i].'9', $label);
                $this->tulis($kolom[$i].'10', '(Rp)');
            }
        }
        $this->gaya('A8:Q10', ['tebal' => true, 'h' => 'center', 'bungkus' => true, 'garis' => true]);
        $this->tinggi(9, 34.1);
    }

    /**
     * @param  array<int, array{lhp: LhpInspektorat, temuan: LhpInspektoratTemuan, tpgr: mixed}>  $lhps  Temuan-temuan dalam satu LHP.
     */
    private function satuLhp(int $baris, int $nomor, array $lhps): int
    {
        $awal = $baris;
        $lhp = $lhps[0]['lhp'];

        foreach ($lhps as $item) {
            $jumlah = max(1, $item['tpgr']->count());
            $terakhir = $item === end($lhps);
            $rentang = $terakhir ? max($jumlah, $awal + 3 - $baris) : $jumlah;
            $tinggi = max(15, $this->tinggiTeks($item['temuan']->judul_temuan, 34.2, 15) / $rentang);

            for ($i = 0; $i < $rentang; $i++) {
                $b = $baris + $i;
                $this->gaya("A{$b}:Q{$b}", ['samping' => true, 'format' => self::ANGKA]);
                $this->gaya("A{$b}", ['samping' => true, 'h' => 'center']);
                $this->gaya("C{$b}:D{$b}", ['samping' => true, 'v' => 'top', 'bungkus' => true]);
                $this->tinggi($b, $tinggi);

                if ($i < $jumlah) {
                    $this->satuTpgr($b, $item['tpgr'][$i] ?? null);
                }
            }

            if ($rentang > 1) {
                $this->sheet->mergeCells("C{$baris}:C".($baris + $rentang - 1));
            }
            $this->tulis("C{$baris}", $item['temuan']->judul_temuan);
            $this->sheet->getStyle("C{$baris}:Q{$baris}")->getBorders()->getTop()->setBorderStyle('thin');
            $baris += $rentang;
        }

        $this->tulis("A{$awal}", "{$nomor}.");
        $this->tulis("B{$awal}", $lhp->nomor_lhp);
        $this->tulis('B'.($awal + 1), mb_strtoupper($lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y')));
        $this->tulis('B'.($awal + 2), mb_strtoupper($lhp->opd?->nama ?? '-'));
        $this->gaya('B'.($awal + 2), ['warna' => 'D9D9D9', 'samping' => true, 'bungkus' => true]);
        $this->sheet->getStyle("A{$awal}:Q{$awal}")->getBorders()->getTop()->setBorderStyle('thin');

        return $baris;
    }

    /**
     * @param  array{tpgr: mixed, jenis: ?string}|null  $isi
     */
    private function satuTpgr(int $baris, ?array $isi): void
    {
        $this->tulis("D{$baris}", $isi ? $isi['tpgr']->nama : '-');

        foreach (['negara', 'daerah', 'kampung'] as $jenis) {
            [$nilai, $ditarik, $sisa] = self::KOLOM[$jenis];
            $cocok = $isi && $isi['jenis'] === $jenis;
            $this->tulis($nilai.$baris, $cocok ? (float) $isi['tpgr']->nilai : 0);
            $this->tulis($ditarik.$baris, $cocok ? (float) $isi['tpgr']->ditarik : 0);
            $this->rumus($sisa.$baris, "{$nilai}{$baris}-{$ditarik}{$baris}");
        }

        $this->rumus("O{$baris}", "E{$baris}+I{$baris}+L{$baris}");
        $this->rumus("P{$baris}", "F{$baris}+J{$baris}+M{$baris}");
        $this->rumus("Q{$baris}", "H{$baris}+K{$baris}+N{$baris}");
    }

    private function barisJumlah(int $baris, string $label, callable $rumus): void
    {
        $this->gaya("A{$baris}:Q{$baris}", ['tebal' => true, 'warna' => self::HIJAU, 'garis' => true, 'format' => self::ANGKA]);
        $this->gabung("A{$baris}:D{$baris}", $label);
        $this->gaya("A{$baris}:D{$baris}", ['tebal' => true, 'warna' => self::HIJAU, 'garis' => true, 'h' => 'center']);
        foreach (array_merge(...array_values(self::KOLOM)) as $kolom) {
            $this->rumus($kolom.$baris, $rumus($kolom));
        }
        $this->tinggi($baris, 18.8);
    }
}
