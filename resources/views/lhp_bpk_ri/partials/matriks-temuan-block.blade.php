{{--
    Satu temuan pada tabel Matriks Pemantauan Tindak Lanjut: satu <tbody> berisi satu baris
    per rekomendasi; sel temuan (kolom 1-4) digabung ke bawah seperti file Excel.
    $t: kunci temuan, $row: isian temuan (termasuk "rekomendasi"), $pilihanLhp.
--}}
@php
    $barisRekomendasi = ($row['rekomendasi'] ?? []) ?: [0 => []];
    $kunciRekomendasi = array_keys($barisRekomendasi);
@endphp
<tbody data-matriks-temuan data-t="{{ $t }}" data-next-r="{{ is_int($t) || ctype_digit((string) $t) ? max(array_map('intval', $kunciRekomendasi)) + 1 : 1 }}">
    @foreach ($barisRekomendasi as $r => $rekomendasi)
        @include('lhp_bpk_ri.partials.matriks-rekomendasi-row', [
            't' => $t,
            'r' => $r,
            'row' => $rekomendasi,
            'temuan' => $row,
            'pertama' => $loop->first,
            'jumlahBaris' => count($barisRekomendasi),
        ])
    @endforeach
</tbody>
