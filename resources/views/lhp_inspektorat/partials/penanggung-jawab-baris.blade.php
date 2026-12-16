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
    $barisSetoran = array_values(array_filter((array) ($isianBaris['setoran'] ?? []), 'is_array'));
    if ($barisSetoran === []) {
        $barisSetoran = [['nilai_selesai' => $isianBaris['nilai_selesai'] ?? '']];
    }
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp
<tr data-repeater-row data-pj-baris class="align-top">
    <td class="px-3 pb-3 pt-5 text-slate-500" data-pj-nomor></td>
    <td class="px-3 py-3">
        @if ($idPenanggungJawab)
            <input type="hidden" name="{{ $namaAwal }}[{{ $i }}][id]" value="{{ $idPenanggungJawab }}">
        @endif
        <input class="{{ $kelasInput }}" name="{{ $namaAwal }}[{{ $i }}][nama]" type="text" required maxlength="255"
            placeholder="Nama penanggung jawab" aria-label="Nama Penanggung Jawab" value="{{ $isianBaris['nama'] ?? '' }}">
        <input type="hidden" name="{{ $namaAwal }}[{{ $i }}][setoran_dikirim]" value="1">
    </td>
    <td class="px-3 py-3">
        <input class="{{ $kelasInput }}" name="{{ $namaAwal }}[{{ $i }}][nilai_temuan]" type="text" inputmode="numeric" autocomplete="off"
            data-rupiah data-pj-nilai="nilai_temuan" required placeholder="0"
            data-pj-input-label-uang="Nilai Temuan Penanggung Jawab"
            data-pj-input-label-administrasi="Jumlah Temuan Penanggung Jawab"
            aria-label="Nilai Temuan Penanggung Jawab" value="{{ $isianBaris['nilai_temuan'] ?? '' }}">
    </td>
    <td class="px-3 py-3">
        <div data-repeater data-repeater-placeholder="__SETORAN__" data-setoran class="space-y-2">
            <div data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($barisSetoran))) + 1 }}" class="space-y-2">
                @foreach ($barisSetoran as $j => $isianSetoran)
                    @include('lhp_inspektorat.partials.setoran-baris', [
                        'namaAwal' => $namaAwal,
                        'i' => $i,
                        'j' => $j,
                        'isianSetoran' => $isianSetoran,
                        'dokumenSetoran' => $dokumenSetoran ?? collect(),
                    ])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('lhp_inspektorat.partials.setoran-baris', [
                    'namaAwal' => $namaAwal,
                    'i' => $i,
                    'j' => '__SETORAN__',
                    'isianSetoran' => [],
                    'dokumenSetoran' => collect(),
                ])
            </template>
            <button type="button" data-repeater-add
                class="w-full rounded-lg border border-dashed border-green-500 px-2 py-1.5 text-xs font-semibold text-green-600 hover:bg-green-50">+ Tambah Setoran</button>
        </div>
        @if ($berkasTersimpan->isNotEmpty())
            <div class="mt-2">
                <p class="text-[11px] font-semibold text-slate-600">Dokumen penanggung jawab sebelumnya</p>
                @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $berkasTersimpan, 'mode' => 'centang'])
            </div>
        @endif
    </td>
    <td class="px-3 py-3">
        <input class="{{ $kelasInput }} bg-slate-50" type="text" readonly tabindex="-1" data-pj-nilai="nilai_selesai"
            data-pj-input-label-uang="Nilai Selesai/Setoran Penanggung Jawab (total)"
            data-pj-input-label-administrasi="Jumlah Selesai/Setoran Penanggung Jawab (total)"
            aria-label="Nilai Selesai/Setoran Penanggung Jawab (total)" value="{{ $isianBaris['nilai_selesai'] ?? '0' }}">
    </td>
    <td class="px-3 py-3">
        <input class="{{ $kelasInput }} bg-slate-50" type="text" readonly tabindex="-1" data-pj-nilai="nilai_belum"
            data-pj-input-label-uang="Nilai Belum Penanggung Jawab (otomatis)"
            data-pj-input-label-administrasi="Jumlah Belum Penanggung Jawab (otomatis)"
            aria-label="Nilai Belum Penanggung Jawab (otomatis)" value="{{ $isianBaris['nilai_belum'] ?? '0' }}">
    </td>
    <td class="px-3 py-3">
        <button type="button" data-repeater-remove
            @if ($idPenanggungJawab) data-konfirmasi-hapus="Penanggung jawab ini sudah tersimpan. Bila dibuang, data beserta dokumennya akan dihapus saat Simpan. Lanjutkan?" @endif
            class="rounded-lg border border-red-500 px-2 py-1 text-xs font-semibold text-red-500 hover:bg-red-50">Hapus</button>
    </td>
</tr>
