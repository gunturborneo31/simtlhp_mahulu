{{--
    Satu baris "Upload LHP": input beberapa file + keterangan.
    $kunci: kunci baris (angka, atau "__TLHP__" untuk template JS)
    $baris: nilai lama baris dari old(), boleh kosong
    $isFirst: baris pertama memakai tombol tambah, baris lain tombol hapus
    $namaAwal / $idAwal / $labelFile / $judul: lihat upload-tlhp.blade.php
--}}
@use('App\Models\LhpInspektoratRekomendasi')
@php
    $namaAwal ??= 'tlhp';
    $idAwal ??= 'tlhp';
    $labelFile ??= 'File LHP';
    $judul ??= 'Upload LHP';
    // $batasKb / $batasTeks: batas ukuran per file (bawaan: batas dokumen Inspektorat).
    $batasKb ??= LhpInspektoratRekomendasi::batasDokumenKb();
    $batasTeks ??= LhpInspektoratRekomendasi::batasDokumenTeks();
    $teksBatasTlhp = 'PDF, JPG, PNG, Word, Excel · maks '.$batasTeks.' per file';
@endphp
<div data-repeater-row class="grid gap-3 rounded-lg border border-slate-200 bg-white p-3 md:grid-cols-[1fr_1fr_auto]">
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700" for="{{ $idAwal }}_berkas_{{ $kunci }}">{{ $labelFile }}</label>
        <input class="w-full text-sm" id="{{ $idAwal }}_berkas_{{ $kunci }}" type="file" multiple name="{{ $namaAwal }}[{{ $kunci }}][berkas][]"
            data-maks-kb="{{ $batasKb }}"
            accept="{{ collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',') }}">
        <p data-dokumen-info data-teks-awal="{{ $teksBatasTlhp }}" data-batas="{{ $batasTeks }}"
            class="mt-1 text-[11px] text-slate-500">{{ $teksBatasTlhp }}</p>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700" for="{{ $idAwal }}_keterangan_{{ $kunci }}">Keterangan</label>
        <textarea class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200"
            id="{{ $idAwal }}_keterangan_{{ $kunci }}" name="{{ $namaAwal }}[{{ $kunci }}][keterangan]" rows="2" maxlength="1000"
            placeholder="Mis. Bukti setor STS dan surat pernyataan">{{ $baris['keterangan'] ?? '' }}</textarea>
    </div>
    <div class="flex items-start pt-6">
        @if ($isFirst)
            <button type="button" data-repeater-add title="Tambah baris {{ $judul }}"
                class="rounded border border-green-500 p-1.5 text-green-500 hover:bg-green-50">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </button>
        @else
            <button type="button" data-repeater-remove title="Hapus baris"
                class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        @endif
    </div>
</div>
