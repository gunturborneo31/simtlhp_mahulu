<?php

namespace App\Exports;

use App\Models\Penomoran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Register dokumen hasil pengawasan (Pedoman Penomoran bagian II.g). Semua sel ditulis sebagai teks
 * agar judul yang diawali "=" tidak dibaca Excel sebagai rumus.
 */
class RegisterPenomoran extends StringValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, Penomoran>  $register
     */
    public function __construct(private Collection $register) {}

    /**
     * @return Collection<int, Penomoran>
     */
    public function collection(): Collection
    {
        return $this->register;
    }

    public function title(): string
    {
        return 'Register Penomoran';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['No Urut', 'Nomor', 'Tanggal Terbit', 'Dokumen', 'Jenis Kegiatan', 'Judul', 'Objek Pengawasan', 'Nomor Surat Tugas', 'Tanggal Surat Tugas', 'Diajukan Oleh', 'Ditetapkan Oleh', 'Diserahkan ke Bagian Perencanaan Program'];
    }

    /**
     * @param  Penomoran  $row
     * @return array<int, ?string>
     */
    public function map($row): array
    {
        return [
            sprintf('%03d', $row->nomor_urut),
            $row->nomor,
            $row->tanggal_terbit->format('d-m-Y'),
            $row->jenis_dokumen,
            $row->kode_jenis.' - '.Penomoran::KODE_JENIS[$row->kode_jenis],
            $row->judul,
            $row->opd?->nama,
            $row->nomor_st,
            $row->tanggal_st->format('d-m-Y'),
            $row->pengaju?->name,
            $row->petugas?->name,
            $row->tanggal_diserahkan?->format('d-m-Y'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:'.$sheet->getHighestColumn().$sheet->getHighestRow())->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_LEGAL)->setFitToWidth(1)->setFitToHeight(0);

        return [1 => ['font' => ['bold' => true]]];
    }
}
