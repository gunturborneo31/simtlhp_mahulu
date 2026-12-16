{{--
    Satu baris repeater rekomendasi pada form Tambah LHP.
    $index: kunci array (angka, atau "__INDEX__" untuk template JS)
    $row: nilai lama baris (dari old()), boleh kosong
    $isFirst: baris pertama memakai tombol tambah, baris lain tombol hapus
    $namaAwal: awalan nama input (default "rekomendasi"; mis. "temuan[0][rekomendasi]")
--}}
@php
    $namaAwal ??= 'rekomendasi';
@endphp
<tr data-repeater-row>
    <td class="px-3 py-2">
        <textarea class="{{ $input }}" name="{{ $namaAwal }}[{{ $index }}][uraian_rekomendasi]" rows="2" required placeholder="Masukkan Uraian Rekomendasi">{{ $row['uraian_rekomendasi'] ?? '' }}</textarea>
        <textarea class="{{ $input }} mt-1" name="{{ $namaAwal }}[{{ $index }}][dokumen_bahan_tl]" rows="2" aria-label="Dokumen bahan tindak lanjut yang harus ada" placeholder="Dokumen bahan tindak lanjut yang harus ada (boleh kosong)">{{ $row['dokumen_bahan_tl'] ?? '' }}</textarea>
    </td>
    <td class="px-3 py-2">
        <select class="{{ $input }}" name="{{ $namaAwal }}[{{ $index }}][rekomendasi_id]" required>
            <option value="">--</option>
            @foreach ($rekomendasiOptions as $id => $kode)
                <option value="{{ $id }}" @selected((string) ($row['rekomendasi_id'] ?? '') === (string) $id)>{{ $kode }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-3 py-2">
        <select class="{{ $input }}" name="{{ $namaAwal }}[{{ $index }}][jenis_status_id]" required data-kategori>
            <option value="">--Pilih Kategori--</option>
            @foreach ($kategoriOptions as $id => $kategori)
                <option value="{{ $id }}" data-kode="{{ $kategoriKode[$id] }}" @selected((string) ($row['jenis_status_id'] ?? '') === (string) $id)>{{ $kategori }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-3 py-2">
        <select class="{{ $input }}" name="{{ $namaAwal }}[{{ $index }}][jenis_kerugian_id]" required>
            <option value="">--Pilih Jenis Kerugian--</option>
            @foreach ($jenisKerugianOptions as $id => $nama)
                <option value="{{ $id }}" @selected((string) ($row['jenis_kerugian_id'] ?? '') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-3 py-2">
        @include('lhp_inspektorat.partials.input-dokumen', ['name' => "{$namaAwal}[{$index}][dokumen]"])
    </td>
    <td class="px-3 py-2">
        @if ($isFirst)
            <button type="button" data-repeater-add
                class="rounded border border-green-500 p-1.5 text-green-500 hover:bg-green-50" title="Tambah baris">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </button>
        @else
            <button type="button" data-repeater-remove
                class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50" title="Hapus baris">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        @endif
    </td>
</tr>
