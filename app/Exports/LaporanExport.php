<?php

namespace App\Exports;

use App\Models\Penandatangan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor laporan ke .xlsx dari partial tabel Blade yang sama dengan tampilan web,
 * sehingga isi file selalu sama dengan yang terlihat di layar.
 * Tata cetak mengikuti format Excel Inspektorat: landscape, kertas Legal, muat satu halaman melebar,
 * ditutup blok tanda tangan (kiri "Mengetahui", kanan tempat/tanggal) bila ada penandatangan aktif.
 */
class LaporanExport implements FromView, ShouldAutoSize, WithColumnWidths, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $data  Variabel untuk view.
     * @param  int  $barisJudul  Jumlah baris judul di atas tabel (tidak diberi garis tepi).
     * @param  array<string, int>  $lebarKolom  Lebar tetap per kolom (mis. ['A' => 5]); jika diisi, teks tabel dibungkus (wrap).
     * @param  array{tempat_tanggal?: string, kiri?: ?Penandatangan, kanan?: ?Penandatangan}  $tandaTangan
     * @param  array<string, string>  $formatKolom  Format angka khusus per kolom (mis. ['G' => '#,##0.00']); lainnya '#,##0'.
     */
    public function __construct(
        private string $view,
        private array $data,
        private string $judulSheet,
        private int $barisJudul,
        private array $lebarKolom = [],
        private array $tandaTangan = [],
        private array $formatKolom = [],
    ) {}

    public function view(): View
    {
        return view($this->view, $this->data);
    }

    public function title(): string
    {
        return mb_substr(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $this->judulSheet), 0, 31);
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return $this->lebarKolom;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $tabel = 'A'.($this->barisJudul + 1).':'.$sheet->getHighestColumn().$sheet->getHighestRow();

        $sheet->getStyle($tabel)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($tabel)->getNumberFormat()->setFormatCode('#,##0');
        foreach ($this->formatKolom as $kolom => $format) {
            $sheet->getStyle($kolom.($this->barisJudul + 1).':'.$kolom.$sheet->getHighestRow())->getNumberFormat()->setFormatCode($format);
        }
        $sheet->getStyle($tabel)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        if ($this->lebarKolom !== []) {
            $sheet->getStyle($tabel)->getAlignment()->setWrapText(true);
            $sheet->getStyle('A1:'.$sheet->getHighestColumn().$sheet->getHighestRow())->getFont()->setName('Arial Narrow')->setSize(10);
        }

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $this->tulisTandaTangan($sheet);

        return [];
    }

    /**
     * Tulis blok tanda tangan dua baris kosong di bawah tabel. Setiap baris digabung 3 kolom & rata tengah
     * (kiri mulai kolom B, kanan berakhir di kolom terakhir) agar tidak ikut melebarkan kolom saat auto size.
     */
    private function tulisTandaTangan(Worksheet $sheet): void
    {
        $kiri = $this->tandaTangan['kiri'] ?? null;
        $kanan = $this->tandaTangan['kanan'] ?? null;

        if (! $kiri && ! $kanan) {
            return;
        }

        $barisAwal = $sheet->getHighestRow() + 2;
        $awalKanan = max(5, Coordinate::columnIndexFromString($sheet->getHighestColumn()) - 2);
        $rentang = ['kiri' => [2, 4], 'kanan' => [$awalKanan, $awalKanan + 2]];

        foreach (['kiri' => $kiri, 'kanan' => $kanan] as $posisi => $pejabat) {
            [$kolomAwal, $kolomAkhir] = array_map(Coordinate::stringFromColumnIndex(...), $rentang[$posisi]);
            $isi = [
                $posisi === 'kanan' ? ($this->tandaTangan['tempat_tanggal'] ?? '') : '',
                $pejabat?->keterangan_atas,
                $pejabat?->jabatan,
                null,
                null,
                null,
                $pejabat?->nama,
                $pejabat?->nip ? "NIP {$pejabat->nip}" : null,
            ];

            foreach ($isi as $urutan => $teks) {
                if ($teks === null || $teks === '') {
                    continue;
                }

                $baris = $barisAwal + $urutan;
                $sheet->setCellValueExplicit($kolomAwal.$baris, $teks, DataType::TYPE_STRING);
                $sheet->mergeCells("{$kolomAwal}{$baris}:{$kolomAkhir}{$baris}");
                $sheet->getStyle($kolomAwal.$baris)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            if ($this->lebarKolom !== []) {
                $sheet->getStyle("{$kolomAwal}{$barisAwal}:{$kolomAkhir}".($barisAwal + 7))->getFont()->setName('Arial Narrow')->setSize(10);
            }

            if ($pejabat) {
                $sheet->getStyle($kolomAwal.($barisAwal + 6))->getFont()->setBold(true)->setUnderline(true);
            }
        }
    }
}
