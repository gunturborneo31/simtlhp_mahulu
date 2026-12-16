{{--
    Pembungkus tabel laporan, dipakai halaman web ($untukExcel = false) dan file Excel ($untukExcel = true).
    Warna memakai inline style agar ikut terbaca saat diekspor ke .xlsx.
--}}
@php
    $angka = fn ($nilai) => $untukExcel ? (float) $nilai : number_format((float) $nilai, 0, ',', '.');
    $persen = fn ($nilai): string => number_format((float) $nilai, 2, ',', '.') . '%';
    $tanggal = fn ($tanggal): string => $tanggal ? $tanggal->locale('id')->translatedFormat('d F Y') : '-';
    $sel = 'border border-slate-300 px-2 py-1.5 align-top';
    $gayaKepala = 'background-color:'.($untukExcel ? '#BFBFBF' : '#e2e8f0').';font-weight:bold;text-align:center;vertical-align:middle';
    $gayaGrup = 'background-color:'.($untukExcel ? '#D99694' : '#f4b183').';font-weight:bold';
    $gayaJumlah = 'background-color:'.($untukExcel ? '#C3D69B' : '#d9d9d9').';font-weight:bold';
    $gayaTotal = 'background-color:#00b050;color:#ffffff;font-weight:bold';
    $kanan = 'text-align:right';
    $tengah = 'text-align:center';
    $labelStatus = [
        'S' => 'Selesai',
        'DP' => 'Dalam Proses',
        'B' => 'Belum Ditindaklanjuti',
        'TDDAS' => 'Tidak Dapat Ditindaklanjuti dengan Alasan yang Sah',
    ];
    $labelStatusBpk = \App\Models\LhpBpkRiTemuanRekomendasi::STATUS;
@endphp

@include("laporan.{$sumber}.{$laporan}")
