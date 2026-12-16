<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithPreCalculateFormulas;

/**
 * Kumpulan lembar acuan dalam satu file Excel.
 */
class BukuLaporan implements Export, WithMultipleSheets, WithPreCalculateFormulas
{
    /**
     * @param  array<int, LembarAcuan>  $lembar
     */
    public function __construct(private array $lembar) {}

    /**
     * @return array<int, LembarAcuan>
     */
    public function sheets(): array
    {
        return $this->lembar;
    }
}
