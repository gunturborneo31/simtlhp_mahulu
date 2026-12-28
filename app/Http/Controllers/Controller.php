<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * Ubah input rupiah berformat Indonesia ("1.500.000" atau "1.500.000,50")
     * menjadi angka biasa ("1500000" / "1500000.50") sebelum divalidasi.
     * Nilai yang sudah berupa angka biasa dibiarkan apa adanya.
     *
     * @param  array<int, string>  $fields  Nama field, boleh memakai wildcard (mis. "lhp.*.nilai").
     */
    protected function normalisasiRupiah(Request $request, array $fields): void
    {
        $input = $request->input();

        foreach (Arr::dot($input) as $key => $value) {
            if (! Str::is($fields, (string) $key) || ! is_string($value)) {
                continue;
            }

            if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d*)?$|^-?\d+,\d*$/', trim($value))) {
                Arr::set($input, $key, rtrim(str_replace(['.', ','], ['', '.'], trim($value)), '.'));
            }
        }

        $request->replace($input);
    }
}
