{{--
    Satu baris rekomendasi pada Matriks Pemantauan Tindak Lanjut (kolom 5-18 file Excel).
    $t: kunci temuan, $r: kunci rekomendasi (atau placeholder "__R__"), $row: nilai isian.
--}}
@php
    $nama = fn (string $kolom): string => "temuan[{$t}][rekomendasi][{$r}][{$kolom}]";
    $statusTerpilih = $row['status'] ?? 'belum_ditindaklanjuti';
    $sel = 'w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp
<tr data-repeater-row data-matriks-rekomendasi class="align-top">
    <td class="px-1.5 py-1.5">
        <textarea name="{{ $nama('uraian_rekomendasi') }}" rows="3" required class="{{ $sel }}" placeholder="Uraian rekomendasi">{{ $row['uraian_rekomendasi'] ?? '' }}</textarea>
    </td>
    <td class="px-1.5 py-1.5">
        <input name="{{ $nama('nilai_rekomendasi') }}" type="text" inputmode="decimal" autocomplete="off" required data-matriks-nilai="rekomendasi"
            class="{{ $sel }} text-right" value="{{ $row['nilai_rekomendasi'] ?? '0' }}">
    </td>
    <td class="px-1.5 py-1.5">
        <textarea name="{{ $nama('tindak_lanjut') }}" rows="3" class="{{ $sel }}" placeholder="Tindak lanjut entitas">{{ $row['tindak_lanjut'] ?? '' }}</textarea>
    </td>
    @foreach (\App\Models\LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS as $status => $kolom)
        <td class="border-l border-slate-100 px-1.5 py-1.5 text-center">
            <input type="radio" name="{{ $nama('status') }}" value="{{ $status }}" required data-matriks-status
                class="size-4 accent-sky-600" title="{{ \App\Models\LhpBpkRiTemuanRekomendasi::STATUS[$status] }}" @checked($statusTerpilih === $status)>
        </td>
        <td class="px-1.5 py-1.5">
            <input name="{{ $nama($kolom) }}" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="{{ $status }}"
                class="{{ $sel }} text-right" value="{{ $row[$kolom] ?? '0' }}">
        </td>
    @endforeach
    <td class="border-l border-slate-100 px-1.5 py-1.5">
        <textarea name="{{ $nama('kesimpulan') }}" rows="3" class="{{ $sel }}" placeholder="Kesimpulan">{{ $row['kesimpulan'] ?? '' }}</textarea>
    </td>
    <td class="px-1.5 py-1.5">
        <input name="{{ $nama('nilai_penyetoran') }}" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="penyetoran"
            class="{{ $sel }} text-right" value="{{ $row['nilai_penyetoran'] ?? '0' }}">
    </td>
    <td class="px-1.5 py-1.5 text-center">
        <button type="button" data-repeater-remove title="Hapus rekomendasi"
            class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </td>
</tr>
