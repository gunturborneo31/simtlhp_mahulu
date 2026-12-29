{{-- Satu tindak lanjut. $nama: awalan nama isian, $i: kunci baris, $baris: isian (tanggal, uraian). --}}
@php($isianTl = 'block w-full rounded border border-slate-200 bg-white px-1.5 py-1 text-xs leading-snug focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-400 disabled:bg-slate-50')
<div data-repeater-row data-tindak-lanjut class="grid grid-cols-[7.5rem_minmax(0,1fr)_1.5rem] items-start gap-1">
    <input name="{{ $nama }}[{{ $i }}][tanggal]" type="date" value="{{ $baris['tanggal'] ?? '' }}" title="Tanggal tindak lanjut" min="2000-01-01" max="2099-12-31" aria-label="Tanggal tindak lanjut"
        class="{{ $isianTl }}" @disabled(! $bisaKelola)>
    <textarea name="{{ $nama }}[{{ $i }}][uraian]" rows="2" aria-label="Tindak lanjut entitas"
        class="{{ $isianTl }}" placeholder="Tindak lanjut entitas" @disabled(! $bisaKelola)>{{ $baris['uraian'] ?? '' }}</textarea>
    @if ($bisaKelola)
        <button type="button" data-repeater-remove title="Hapus tindak lanjut ini" aria-label="Hapus tindak lanjut ini"
            class="mt-0.5 inline-flex size-6 items-center justify-center rounded border border-red-300 text-red-500 hover:bg-red-50">&times;</button>
    @endif
</div>
