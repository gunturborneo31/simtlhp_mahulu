{{-- Satu baris unggahan kolom 19: beberapa file + satu keterangan. $b: kunci baris, $pertama: tombol tambah atau hapus. --}}
<div data-repeater-row class="border-b border-slate-200 px-1.5 py-1 last:border-b-0">
    <div class="flex items-start gap-1">
        <input type="file" multiple name="{{ $namaBerkas($b) }}[berkas][]" accept="{{ $terima }}"
            data-maks-kb="{{ \App\Models\LhpInspektoratRekomendasi::batasDokumenKb() }}"
            title="Pilih satu atau beberapa file (tahan Ctrl/Cmd)"
            class="min-w-0 flex-1 text-[11px] file:mr-1 file:rounded file:border-0 file:bg-sky-100 file:px-1.5 file:py-0.5 file:text-[11px] file:font-semibold file:text-sky-700">
        @if ($pertama)
            <button type="button" data-repeater-add title="Tambah baris berkas dengan keterangan lain" class="{{ $tombol }} border-green-500 text-green-600 hover:bg-green-50">
                <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </button>
        @else
            <button type="button" data-repeater-remove title="Hapus baris berkas" class="{{ $tombol }} border-red-500 text-red-500 hover:bg-red-50">
                <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        @endif
    </div>
    <textarea name="{{ $namaBerkas($b) }}[keterangan]" rows="2" maxlength="1000" placeholder="Keterangan berkas, mis. Bukti setor STS"
        class="mt-1 block w-full rounded border border-slate-200 px-1.5 py-1 text-[11px] leading-snug focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-300"></textarea>
</div>
