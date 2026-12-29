<?php

namespace App\Exports;

use App\Models\Penandatangan;
use App\Services\LaporanInspektorat;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithPreCalculateFormulas;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dasar lembar ekspor yang meniru file Excel acuan Inspektorat
 * ("Daftar Temuan dan Kerugian.xlsx" dan "Matrik Temuan.xlsx"): font, warna, garis, lebar kolom, dan rumus.
 */
abstract class LembarAcuan implements FromArray, WithEvents, WithPreCalculateFormulas, WithTitle
{
    protected const ANGKA = '_(* #,##0_);_(* \(#,##0\);_(* "-"??_);_(@_)';

    protected const ANGKA_DESIMAL = '_(* #,##0.00_);_(* \(#,##0.00\);_(* "-"??_);_(@_)';

    protected const ABU = 'BFBFBF';

    protected const HIJAU_MUDA = 'D7E4BD';

    protected const HIJAU = 'C3D69B';

    protected const MERAH_MUDA = 'D99694';

    protected const UNGU = 'B3A2C7';

    protected Worksheet $sheet;

    protected string $font = 'Calibri';

    protected float $ukuran = 11;

    /**
     * @param  array<string, mixed>  $data  Hasil susun() laporan (bagian "data").
     * @param  array<string, int|string>  $filter
     * @param  array{tempat_tanggal?: string, kiri?: ?Penandatangan, kanan?: ?Penandatangan}  $tandaTangan
     */
    public function __construct(
        protected array $data,
        protected array $filter = [],
        protected array $tandaTangan = [],
    ) {}

    abstract protected function isi(): void;

    public function array(): array
    {
        return [];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $this->sheet = $event->sheet->getDelegate();
            $this->isi();
        }];
    }

    public static function judulSheet(string $judul): string
    {
        return trim(mb_substr(str_replace(['[', ']', ':', '*', '?', '/', '\\', "'"], ' ', $judul), 0, 31)) ?: 'Laporan';
    }

    /**
     * Nama dan kode jenis pemeriksaan seperti tertulis pada acuan; jenis lain memakai nama dari Master.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const PEMERIKSAAN = [
        'Audit Kinerja/Reguler/Rutin' => ['PEMERIKSAAN REGULER/RUTIN', 'REG'],
        'Audit Keuangan/Audit Ketaatan' => ['AUDIT KEUANGAN/AUDIT KETAATAN', 'KTTN'],
        'PDTT/Terpadu' => ['PEMERIKSAAN TERPADU', 'PDTT'],
        'Kasus/Khusus' => ['PEMERIKSAAN KASUS', 'KASUS'],
    ];

    public static function namaPemeriksaan(string $jenis): string
    {
        return self::PEMERIKSAAN[$jenis][0] ?? mb_strtoupper($jenis);
    }

    public static function kodePemeriksaan(string $jenis): string
    {
        return self::PEMERIKSAAN[$jenis][1] ?? mb_strtoupper($jenis);
    }

    protected function kolom(int $nomor): string
    {
        return Coordinate::stringFromColumnIndex($nomor);
    }

    /**
     * Teks selalu ditulis sebagai teks, sehingga isian pengguna tidak pernah dijalankan sebagai rumus.
     */
    protected function tulis(string $sel, string|int|float|null $nilai): void
    {
        if ($nilai !== null && $nilai !== '') {
            $this->sheet->setCellValueExplicit($sel, $nilai, is_string($nilai) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
        }
    }

    protected function rumus(string $sel, string $rumus): void
    {
        $this->sheet->setCellValueExplicit($sel, '='.$rumus, DataType::TYPE_FORMULA);
    }

    protected function gabung(string $rentang, string|int|float|null $nilai = null): void
    {
        $this->tulis(explode(':', $rentang)[0], $nilai);
        $this->sheet->mergeCells($rentang);
    }

    /**
     * @param  array{tebal?: bool, garisBawah?: bool, ukuran?: float, font?: string, warna?: string, h?: string, v?: string, bungkus?: bool, garis?: bool, samping?: bool, format?: string}  $opsi
     */
    protected function gaya(string $rentang, array $opsi): void
    {
        $gaya = ['font' => [
            'name' => $opsi['font'] ?? $this->font,
            'size' => $opsi['ukuran'] ?? $this->ukuran,
            'bold' => $opsi['tebal'] ?? false,
            'underline' => $opsi['garisBawah'] ?? false,
        ], 'alignment' => [
            'horizontal' => $opsi['h'] ?? Alignment::HORIZONTAL_GENERAL,
            'vertical' => $opsi['v'] ?? Alignment::VERTICAL_CENTER,
            'wrapText' => $opsi['bungkus'] ?? false,
        ]];

        if (isset($opsi['warna'])) {
            $gaya['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $opsi['warna']]];
        }
        if ($opsi['garis'] ?? false) {
            $gaya['borders'] = ['allBorders' => ['borderStyle' => Border::BORDER_THIN]];
        }
        if ($opsi['samping'] ?? false) {
            $gaya['borders'] = ['left' => ['borderStyle' => Border::BORDER_THIN], 'right' => ['borderStyle' => Border::BORDER_THIN], 'vertical' => ['borderStyle' => Border::BORDER_THIN]];
        }
        if (isset($opsi['format'])) {
            $gaya['numberFormat'] = ['formatCode' => $opsi['format']];
        }

        $this->sheet->getStyle($rentang)->applyFromArray($gaya);
    }

    /**
     * @param  array<int, float>  $lebar  Lebar kolom berurutan mulai kolom A.
     */
    protected function lebarKolom(array $lebar): void
    {
        foreach (array_values($lebar) as $urutan => $nilai) {
            $this->sheet->getColumnDimension($this->kolom($urutan + 1))->setAutoSize(false)->setWidth($nilai);
        }
    }

    protected function tinggi(int $baris, float $tinggi): void
    {
        $this->sheet->getRowDimension($baris)->setRowHeight(min(409, $tinggi));
    }

    /**
     * Perkiraan tinggi teks yang dibungkus; Excel tidak menghitung otomatis untuk sel gabungan.
     */
    protected function tinggiTeks(?string $teks, float $lebar, float $perBaris = 13): float
    {
        $huruf = max(1, (int) floor($lebar * 1.05));
        $baris = array_sum(array_map(fn (string $potong): int => max(1, (int) ceil(mb_strlen($potong) / $huruf)), explode("\n", (string) $teks)));

        return $baris * $perBaris + 2;
    }

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $tepi  kiri, kanan, atas, bawah (inci).
     */
    protected function cetak(array $tepi, int $barisKepalaAwal, int $barisKepalaAkhir): void
    {
        $this->sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($barisKepalaAwal, $barisKepalaAkhir)
            ->setPrintArea('A1:'.$this->sheet->getHighestColumn().$this->sheet->getHighestRow());
        $this->sheet->getPageMargins()->setLeft($tepi[0])->setRight($tepi[1])->setTop($tepi[2])->setBottom($tepi[3]);
    }

    /**
     * @param  array{0: int, 1: int}  $kiri  Kolom awal dan akhir blok kiri.
     * @param  array{0: int, 1: int}  $kanan
     */
    protected function tulisTandaTangan(int $baris, array $kiri, array $kanan, string $posisiTanggal = 'kanan', bool $garisBawah = true): void
    {
        if (! ($this->tandaTangan['kiri'] ?? null) && ! ($this->tandaTangan['kanan'] ?? null)) {
            return;
        }

        foreach (['kiri' => $kiri, 'kanan' => $kanan] as $posisi => [$awal, $akhir]) {
            $pejabat = $this->tandaTangan[$posisi] ?? null;
            $isi = [
                0 => $posisi === $posisiTanggal ? ($this->tandaTangan['tempat_tanggal'] ?? null) : null,
                1 => $pejabat?->keterangan_atas,
                2 => $pejabat?->jabatan,
                6 => $pejabat?->nama,
                7 => $pejabat?->nip ? "NIP. {$pejabat->nip}" : null,
            ];

            foreach (array_filter($isi) as $urutan => $teks) {
                $rentang = $this->kolom($awal).($baris + $urutan).':'.$this->kolom($akhir).($baris + $urutan);
                $this->gabung($rentang, $teks);
                $this->gaya($rentang, ['tebal' => $urutan >= 2, 'garisBawah' => $garisBawah && $urutan === 6, 'h' => 'center', 'bungkus' => $urutan === 2]);
            }

            if ($pejabat) {
                $lebar = array_sum(array_map(fn (int $k): float => $this->sheet->getColumnDimension($this->kolom($k))->getWidth(), range($awal, $akhir)));
                $tinggi = $this->tinggiTeks($pejabat->jabatan, $lebar, 15);
                $this->tinggi($baris + 2, max($tinggi, $this->sheet->getRowDimension($baris + 2)->getRowHeight()));
            }
        }
    }

    /**
     * Tiga baris keterangan instansi di atas tabel.
     *
     * @param  array{0: string, 1: string, 2: string}  $kolom  Kolom label, titik dua, dan nilai.
     */
    protected function tulisInstansi(int $baris, array $kolom): void
    {
        $isi = [
            'APARAT PENGAWASAN FUNGSIONAL' => 'INSPEKTORAT KABUPATEN MAHAKAM ULU',
            'PROVINSI' => 'KALIMANTAN TIMUR',
            'TAHUN PEMERIKSAAN' => (string) ($this->filter['tahun'] ?? 'SEMUA'),
            ...(isset($this->filter['status_tl']) ? ['STATUS TINDAK LANJUT' => mb_strtoupper(LaporanInspektorat::PILIHAN_STATUS[$this->filter['status_tl']])] : []),
        ];

        $akhirLabel = $this->kolom(Coordinate::columnIndexFromString($kolom[1]) - 1);

        foreach ($isi as $label => $nilai) {
            $this->sheet->mergeCells("{$kolom[0]}{$baris}:{$akhirLabel}{$baris}");
            foreach ([$label, ':', $nilai] as $urutan => $teks) {
                $this->tulis($kolom[$urutan].$baris, $teks);
                $this->gaya($kolom[$urutan].$baris, ['tebal' => true, 'h' => $urutan === 1 ? 'center' : 'left']);
            }
            $baris++;
        }
    }
}
