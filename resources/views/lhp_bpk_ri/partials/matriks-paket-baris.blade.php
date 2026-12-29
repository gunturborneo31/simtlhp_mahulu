{{-- Satu paket pekerjaan pada sebuah rekomendasi. $nama: awalan nama isian, $p: kunci paket, $paket: isian paket. --}}
@php($isianPaket = 'block w-full rounded border border-slate-200 bg-white px-1.5 py-1 text-xs leading-snug focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-400')
<div data-matriks-paket class="grid grid-cols-[minmax(0,1fr)_11rem_8rem_1.5rem] items-start gap-1">
    <textarea name="{{ $nama }}[{{ $p }}][nama_paket]" rows="2" maxlength="500" aria-label="Nama Paket Pekerjaan"
        class="{{ $isianPaket }}" placeholder="Nama Paket Pekerjaan">{{ $paket['nama_paket'] ?? '' }}</textarea>
    <textarea name="{{ $nama }}[{{ $p }}][nama_penyedia]" rows="2" maxlength="255" aria-label="Nama Penyedia"
        class="{{ $isianPaket }}" placeholder="Nama Penyedia">{{ $paket['nama_penyedia'] ?? '' }}</textarea>
    <input name="{{ $nama }}[{{ $p }}][nilai]" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="paket" aria-label="Nilai Paket"
        class="{{ $isianPaket }} text-right" placeholder="Nilai (Rp)" value="{{ $paket['nilai'] ?? '' }}">
    <button type="button" data-matriks-hapus-paket title="Hapus paket ini" aria-label="Hapus paket ini"
        class="mt-0.5 inline-flex size-6 items-center justify-center rounded border border-red-300 text-red-500 hover:bg-red-50">&times;</button>
</div>
