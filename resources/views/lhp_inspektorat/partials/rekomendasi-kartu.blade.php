{{--
    Satu rekomendasi pada form Tambah/Edit LHP, berbentuk kartu: uraian, dokumen bahan TL, kode, kategori,
    jenis kerugian, lalu "Upload TLHP" dan daftar "Penanggung Jawab" milik rekomendasi ini.
    $t: kunci temuan, $r: kunci rekomendasi (angka, atau "__INDEX__" untuk template JS)
    $row: isian rekomendasi dari old() atau data tersimpan (boleh kosong); $row['id'] diisi bila sudah tersimpan
    $bisaDihapus: tampilkan tombol hapus rekomendasi
    Variabel dari form: $dokumenRekomendasi, $tlhpRekomendasi (berkas tersimpan per id rekomendasi), $input,
    $rekomendasiOptions, $kategoriOptions, $kategoriKode, $jenisKerugianOptions
--}}
@php
    $namaAwal = "temuan[{$t}][rekomendasi][{$r}]";
    $idRekomendasi = $row['id'] ?? null;
    $dokumenLama = $idRekomendasi ? (($dokumenRekomendasi ?? collect())->get((int) $idRekomendasi) ?? collect()) : collect();
    $tlhpTersimpan = $idRekomendasi ? (($tlhpRekomendasi ?? collect())->get((int) $idRekomendasi) ?? collect()) : collect();
@endphp
<div data-repeater-row data-rekomendasi-kartu class="rounded-lg border border-slate-300 bg-white p-3">
    @if ($idRekomendasi)
        <input type="hidden" name="{{ $namaAwal }}[id]" value="{{ $idRekomendasi }}">
    @endif
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h4 class="text-sm font-semibold text-slate-800">Rekomendasi <span data-nomor-rekomendasi></span></h4>
        @if ($bisaDihapus)
            <button type="button" data-repeater-remove
                @if ($idRekomendasi) data-konfirmasi-hapus="Rekomendasi ini sudah tersimpan. Bila dibuang, rekomendasi beserta dokumen, file TLHP, penanggung jawab, dan TPGR-nya akan dihapus saat Simpan. Lanjutkan?" @endif
                class="rounded-lg border border-red-500 px-2.5 py-1 text-xs font-semibold text-red-500 hover:bg-red-50">Hapus Rekomendasi</button>
        @endif
    </div>

    <div class="mt-2 grid gap-3 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Uraian Rekomendasi <span class="text-red-500">*</span></label>
            <textarea class="{{ $input }}" name="{{ $namaAwal }}[uraian_rekomendasi]" rows="2" required aria-label="Uraian Rekomendasi" placeholder="Masukkan Uraian Rekomendasi">{{ $row['uraian_rekomendasi'] ?? '' }}</textarea>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Dokumen Bahan Tindak Lanjut</label>
            <textarea class="{{ $input }}" name="{{ $namaAwal }}[dokumen_bahan_tl]" rows="2" aria-label="Dokumen bahan tindak lanjut yang harus ada" placeholder="Dokumen bahan tindak lanjut yang harus ada (boleh kosong)">{{ $row['dokumen_bahan_tl'] ?? '' }}</textarea>
        </div>
    </div>
    <div class="mt-2 grid gap-3 md:grid-cols-4">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Kode Rekomendasi <span class="text-red-500">*</span></label>
            <select class="{{ $input }}" name="{{ $namaAwal }}[rekomendasi_id]" required aria-label="Kode Rekomendasi">
                <option value="">--</option>
                @foreach ($rekomendasiOptions as $id => $kode)
                    <option value="{{ $id }}" @selected((string) ($row['rekomendasi_id'] ?? '') === (string) $id)>{{ $kode }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Jenis Rekomendasi <span class="text-red-500">*</span></label>
            <select class="{{ $input }}" name="{{ $namaAwal }}[jenis_rekomendasi]" required data-jenis-rekomendasi aria-label="Jenis Rekomendasi">
                <option value="{{ \App\Models\LhpInspektoratRekomendasi::JENIS_UANG }}" @selected(($row['jenis_rekomendasi'] ?? \App\Models\LhpInspektoratRekomendasi::JENIS_UANG) === \App\Models\LhpInspektoratRekomendasi::JENIS_UANG)>Uang</option>
                <option value="{{ \App\Models\LhpInspektoratRekomendasi::JENIS_ADMINISTRASI }}" @selected(($row['jenis_rekomendasi'] ?? '') === \App\Models\LhpInspektoratRekomendasi::JENIS_ADMINISTRASI)>Administrasi</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Kategori <span class="text-red-500">*</span></label>
            <select class="{{ $input }}" name="{{ $namaAwal }}[jenis_status_id]" required data-kategori aria-label="Kategori">
                <option value="">--Pilih Kategori--</option>
                @foreach ($kategoriOptions as $id => $kategori)
                    <option value="{{ $id }}" data-kode="{{ $kategoriKode[$id] }}" @selected((string) ($row['jenis_status_id'] ?? '') === (string) $id)>{{ $kategori }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Jenis Kerugian <span class="text-red-500">*</span></label>
            <select class="{{ $input }}" name="{{ $namaAwal }}[jenis_kerugian_id]" required aria-label="Jenis Kerugian">
                <option value="">--Pilih Jenis Kerugian--</option>
                @foreach ($jenisKerugianOptions as $id => $nama)
                    <option value="{{ $id }}" @selected((string) ($row['jenis_kerugian_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if ($dokumenLama->isNotEmpty())
        <div class="mt-2">
            <p class="text-[11px] font-semibold text-slate-600">Dokumen rekomendasi tersimpan:</p>
            @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $dokumenLama, 'mode' => 'centang'])
        </div>
    @endif

    <div class="mt-3 space-y-3">
        @if ($tlhpTersimpan->isNotEmpty())
            <div class="space-y-2">
                <p class="text-sm font-semibold text-slate-700">File TLHP tersimpan ({{ $tlhpTersimpan->count() }})</p>
                @include('lhp_inspektorat.partials.daftar-tlhp', ['daftarBerkas' => $tlhpTersimpan, 'labelBerkas' => 'file TLHP', 'bisaHapus' => false, 'pilihHapus' => true])
                <p class="text-xs text-slate-500">Centang <span class="font-semibold">Hapus</span> pada file yang ingin dibuang; file terhapus saat Simpan.</p>
            </div>
        @endif

        @include('lhp_inspektorat.partials.upload-tlhp', ['namaAwal' => "{$namaAwal}[tlhp]", 'idAwal' => "temuan_{$t}_rekomendasi_{$r}_tlhp", 'judul' => 'Upload TLHP', 'labelFile' => 'File TLHP'])

        @include('lhp_inspektorat.partials.penanggung-jawab', ['namaAwal' => "{$namaAwal}[penanggung_jawab]", 'baris' => $row['penanggung_jawab'] ?? []])
    </div>
</div>
