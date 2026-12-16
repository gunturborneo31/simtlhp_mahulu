{{--
    Satu baris repeater rekomendasi pada form Tambah LHP.
    $index: kunci array (angka, atau "__INDEX__" untuk template JS)
    $row: nilai lama baris (dari old()), boleh kosong
    $isFirst: baris pertama memakai tombol tambah, baris lain tombol hapus
    $namaAwal: awalan nama input (default "rekomendasi"; mis. "temuan[0][rekomendasi]")
    $row['id']: diisi bila baris ini rekomendasi yang sudah tersimpan (form Edit LHP)
    $dokumenRekomendasi: koleksi berkas "Upload dokumen" per id rekomendasi tersimpan (form Edit LHP)
    $pakaiUpload: tampilkan kolom "Upload dokumen" (default true). Form Tambah/Edit LHP memakai false karena
                  dokumen diunggah per penanggung jawab; dokumen lama rekomendasi tetap tampil & bisa dihapus.
--}}
@php
    $namaAwal ??= 'rekomendasi';
    $pakaiUpload ??= true;
    $idRekomendasi = $row['id'] ?? null;
    $berkasTersimpan = $idRekomendasi ? (($dokumenRekomendasi ?? collect())->get((int) $idRekomendasi) ?? collect()) : collect();
@endphp
<tr data-repeater-row>
    <td class="px-3 py-2">
        @if ($idRekomendasi)
            <input type="hidden" name="{{ $namaAwal }}[{{ $index }}][id]" value="{{ $idRekomendasi }}">
        @endif
        <textarea class="{{ $input }}" name="{{ $namaAwal }}[{{ $index }}][uraian_rekomendasi]" rows="2" required placeholder="Masukkan Uraian Rekomendasi">{{ $row['uraian_rekomendasi'] ?? '' }}</textarea>
        <textarea class="{{ $input }} mt-1" name="{{ $namaAwal }}[{{ $index }}][dokumen_bahan_tl]" rows="2" aria-label="Dokumen bahan tindak lanjut yang harus ada" placeholder="Dokumen bahan tindak lanjut yang harus ada (boleh kosong)">{{ $row['dokumen_bahan_tl'] ?? '' }}</textarea>
        @if (! $pakaiUpload && $berkasTersimpan->isNotEmpty())
            <p class="mt-1 text-[11px] font-semibold text-slate-600">Dokumen rekomendasi tersimpan:</p>
            @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $berkasTersimpan, 'mode' => 'centang'])
        @endif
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
    @if ($pakaiUpload)
        <td class="px-3 py-2">
            @include('lhp_inspektorat.partials.input-dokumen', ['name' => "{$namaAwal}[{$index}][dokumen]"])
            @if ($berkasTersimpan->isNotEmpty())
                @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $berkasTersimpan, 'mode' => 'centang'])
                <p class="mt-1 text-[11px] text-slate-500">File baru ditambahkan; centang Hapus untuk membuang file.</p>
            @endif
        </td>
    @endif
    <td class="px-3 py-2">
        @if ($isFirst)
            <button type="button" data-repeater-add
                class="rounded border border-green-500 p-1.5 text-green-500 hover:bg-green-50" title="Tambah baris">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </button>
        @else
            <button type="button" data-repeater-remove
                @if ($idRekomendasi) data-konfirmasi-hapus="Rekomendasi ini sudah tersimpan. Bila dibuang, rekomendasi beserta dokumen dan TPGR-nya akan dihapus saat Simpan. Lanjutkan?" @endif
                class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50" title="Hapus baris">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        @endif
    </td>
</tr>
