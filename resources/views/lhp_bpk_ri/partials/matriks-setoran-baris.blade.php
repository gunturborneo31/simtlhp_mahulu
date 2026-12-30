{{-- Satu setoran (cicilan) sebuah paket: nilai, tanggal, dan buktinya. $nama & $berkas: awalan nama isian dan bukti, $s: kunci setoran, $setoran: isian setoran. --}}
@php($isianSetoran = 'block w-full rounded border border-slate-200 bg-white px-1.5 py-1 text-xs leading-snug text-slate-800 focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-400')
@php($labelSetoran = 'block min-w-0 text-[10px] leading-tight text-slate-500')
<div data-matriks-setoran class="grid grid-cols-[8.5rem_8rem_minmax(0,1fr)_minmax(0,1fr)_1.5rem] items-end gap-1 border-t border-dashed border-slate-200 pt-1">
    <label class="{{ $labelSetoran }}">Setor (Rp)
        <input name="{{ $nama }}[{{ $s }}][nilai]" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="paket_setor"
            class="{{ $isianSetoran }} text-right" value="{{ $setoran['nilai'] ?? '' }}" title="Bila hanya satu setoran dan nilainya kosong, dianggap sama dengan Sesuai">
    </label>
    <label class="{{ $labelSetoran }}">Tgl Setor
        <input name="{{ $nama }}[{{ $s }}][tanggal]" type="date" min="2000-01-01" max="2099-12-31" class="{{ $isianSetoran }}" value="{{ $setoran['tanggal'] ?? '' }}">
    </label>
    <label class="{{ $labelSetoran }}">Bukti
        <input type="file" multiple name="{{ $berkas }}-{{ $s }}][berkas][]" title="Bukti setoran ini (boleh beberapa file)"
            accept="{{ collect(\App\Models\LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',') }}"
            data-maks-kb="{{ \App\Models\LhpBpkRiTemuanRekomendasi::batasBerkasKb() }}"
            class="block w-full py-0.5 text-[11px] file:mr-1 file:rounded file:border-0 file:bg-sky-100 file:px-1.5 file:py-0.5 file:text-[11px] file:font-semibold file:text-sky-700">
    </label>
    <label class="{{ $labelSetoran }}">Keterangan bukti
        <input type="text" name="{{ $berkas }}-{{ $s }}][keterangan]" maxlength="1000" placeholder="mis. STS 18 Mei 2026" class="{{ $isianSetoran }}">
    </label>
    <button type="button" data-matriks-hapus-setoran title="Hapus setoran ini" aria-label="Hapus setoran ini"
        class="mb-0.5 inline-flex size-6 items-center justify-center rounded border border-red-300 text-red-500 hover:bg-red-50">&times;</button>
</div>
