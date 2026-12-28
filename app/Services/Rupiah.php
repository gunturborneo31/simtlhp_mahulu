<?php

namespace App\Services;

/**
 * Format nilai rupiah untuk isian & tampilan form: sen ditulis hanya bila ada,
 * sehingga menyimpan ulang form tidak pernah membulatkan nilai yang tersimpan.
 */
class Rupiah
{
    public static function format(mixed $nilai): string
    {
        $nilai = round((float) $nilai, 2);

        return number_format($nilai, fmod($nilai, 1) == 0 ? 0 : 2, ',', '.');
    }
}
