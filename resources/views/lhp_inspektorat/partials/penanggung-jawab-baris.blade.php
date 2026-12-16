{{--
    Satu baris penanggung jawab: nama, nilai temuan, dan nilai selesai/setoran (diisi manual), serta
    nilai belum = nilai temuan - nilai selesai/setoran (otomatis, hanya-baca, dihitung ulang di server).
    $namaAwal: nama input dasar daftar (lihat penanggung-jawab.blade.php), $i: kunci baris (angka, atau "__PJ__" untuk template JS), $isianBaris: ['id' => ..., 'nama' => ..., 'nilai_temuan' => ..., ...]
    $dokumenPenanggungJawab: koleksi berkas "Upload dokumen" per id penanggung jawab tersimpan (form Edit LHP)
    Kolom "Upload dokumen" boleh beberapa file, masing-masing kotak dengan keterangan (lihat partial input-dokumen).
--}}
@php
    $idPenanggungJawab = $isianBaris['id'] ?? null;
    $berkasTersimpan = $idPenanggungJawab ? (($dokumenPenanggungJawab ?? collect())->get((int) $idPenanggungJawab) ?? collect()) : collect();
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp
<tr data-repeater-row data-pj-baris>
    <td class="px-3 py-2 text-slate-500" data-pj-nomor></td>
    <td class="px-3 py-2">
        @if ($idPenanggungJawab)
            <input type="hidden" name="{{ $namaAwal }}[{{ $i }}][id]" value="{{ $idPenanggungJawab }}">
        @endif
        <input class="{{ $kelasInput }}" name="{{ $namaAwal }}[{{ $i }}][nama]" type="text" required maxlength="255"
            placeholder="Nama penanggung jawab" aria-label="Nama Penanggung Jawab" value="{{ $isianBaris['nama'] ?? '' }}">
    </td>
    @foreach (\App\Models\LhpInspektoratPenanggungJawab::LABEL_NILAI as $kolom => $labelNilai)
        <td class="px-3 py-2">
            @if ($kolom === \App\Models\LhpInspektoratPenanggungJawab::KOLOM_OTOMATIS)
                <input class="{{ $kelasInput }} bg-slate-50" type="text" readonly tabindex="-1" data-pj-nilai="{{ $kolom }}"
                    data-pj-input-label-uang="{{ $labelNilai }} Penanggung Jawab (otomatis)"
                    data-pj-input-label-administrasi="{{ str_replace('Nilai ', 'Jumlah ', $labelNilai) }} Penanggung Jawab (otomatis)"
                    aria-label="{{ $labelNilai }} Penanggung Jawab (otomatis)" value="{{ $isianBaris[$kolom] ?? '0' }}">
                @continue
            @endif
            <input class="{{ $kelasInput }}" name="{{ $namaAwal }}[{{ $i }}][{{ $kolom }}]" type="text" inputmode="numeric" autocomplete="off"
                data-rupiah data-pj-nilai="{{ $kolom }}" @if ($kolom === 'nilai_temuan') required @endif placeholder="0"
                data-pj-input-label-uang="{{ $labelNilai }} Penanggung Jawab"
                data-pj-input-label-administrasi="{{ str_replace('Nilai ', 'Jumlah ', $labelNilai) }} Penanggung Jawab"
                aria-label="{{ $labelNilai }} Penanggung Jawab" value="{{ $isianBaris[$kolom] ?? '' }}">
        </td>
    @endforeach
    <td class="px-3 py-2">
        @include('lhp_inspektorat.partials.input-dokumen', [
            'name' => "{$namaAwal}[{$i}][dokumen]",
            'pakaiKeterangan' => true,
            'keteranganAwal' => $isianBaris['dokumen'][0]['keterangan'] ?? '',
        ])
        @if ($berkasTersimpan->isNotEmpty())
            @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $berkasTersimpan, 'mode' => 'centang'])
            <p class="mt-1 text-[11px] text-slate-500">File baru ditambahkan; centang Hapus untuk membuang file.</p>
        @endif
    </td>
    <td class="px-3 py-2">
        <button type="button" data-repeater-remove
            @if ($idPenanggungJawab) data-konfirmasi-hapus="Penanggung jawab ini sudah tersimpan. Bila dibuang, data beserta dokumennya akan dihapus saat Simpan. Lanjutkan?" @endif
            class="rounded-lg border border-red-500 px-2 py-1 text-xs font-semibold text-red-500 hover:bg-red-50">Hapus</button>
    </td>
</tr>
