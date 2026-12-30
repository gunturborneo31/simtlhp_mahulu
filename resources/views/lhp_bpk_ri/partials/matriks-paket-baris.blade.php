{{-- Satu paket pekerjaan pada sebuah rekomendasi: nama, penyedia, nilai, lalu nilai sesuai dan setoran (bisa dicicil). $nama & $berkas: awalan nama isian dan bukti, $p: kunci paket, $paket: isian paket. --}}
@php($isianPaket = 'block w-full rounded border border-slate-200 bg-white px-1.5 py-1 text-xs leading-snug focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-400')
@php($daftarSetoran = array_values($paket['setoran'] ?? []) ?: [['nilai' => $paket['setor'] ?? '', 'tanggal' => $paket['tgl_setor'] ?? '']])
@php($labelPaket = 'block text-[10px] leading-tight text-slate-500')
<div data-matriks-paket class="space-y-1 rounded border border-slate-200 bg-slate-50/60 p-1">
<div class="grid grid-cols-[minmax(0,1fr)_11rem_8rem_1.5rem] items-start gap-1">
    @if (! empty($paket['id']))
        <input type="hidden" name="{{ $nama }}[{{ $p }}][id]" value="{{ $paket['id'] }}">
    @endif
    <textarea name="{{ $nama }}[{{ $p }}][nama_paket]" rows="2" maxlength="500" aria-label="Nama Paket Pekerjaan"
        class="{{ $isianPaket }}" placeholder="Nama Paket Pekerjaan">{{ $paket['nama_paket'] ?? '' }}</textarea>
    <textarea name="{{ $nama }}[{{ $p }}][nama_penyedia]" rows="2" maxlength="255" aria-label="Nama Penyedia"
        class="{{ $isianPaket }}" placeholder="Nama Penyedia">{{ $paket['nama_penyedia'] ?? '' }}</textarea>
    <input name="{{ $nama }}[{{ $p }}][nilai]" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="paket" aria-label="Nilai Rekomendasi Paket"
        class="{{ $isianPaket }} text-right" placeholder="Nilai (Rp)" value="{{ $paket['nilai'] ?? '' }}">
    <button type="button" data-matriks-hapus-paket title="Hapus paket ini" aria-label="Hapus paket ini"
        class="mt-0.5 inline-flex size-6 items-center justify-center rounded border border-red-300 text-red-500 hover:bg-red-50">&times;</button>
</div>
<div class="grid grid-cols-3 items-start gap-1">
    <label class="{{ $labelPaket }}">Sesuai (Rp)
        <input name="{{ $nama }}[{{ $p }}][sesuai]" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="paket_sesuai"
            class="{{ $isianPaket }} text-right text-slate-800" value="{{ $paket['sesuai'] ?? '' }}">
    </label>
    <div class="{{ $labelPaket }} text-right">Total Setor (Rp)
        <span data-matriks-setor-paket class="block px-1.5 py-1 text-xs font-semibold text-slate-700"></span>
    </div>
    <div class="{{ $labelPaket }} text-right">Sisa (Rp)
        <span data-matriks-sisa-paket class="block px-1.5 py-1 text-xs font-semibold text-slate-700"></span>
    </div>
</div>
<div data-matriks-daftar-setoran data-nama="{{ $nama }}[{{ $p }}][setoran]" data-berkas="{{ $berkas }}[{{ $p }}" data-next-s="{{ count($daftarSetoran) }}" class="space-y-1">
    @foreach ($daftarSetoran as $setoran)
        @include('lhp_bpk_ri.partials.matriks-setoran-baris', ['nama' => "{$nama}[{$p}][setoran]", 'berkas' => "{$berkas}[{$p}", 's' => $loop->index, 'setoran' => $setoran])
    @endforeach
    <button type="button" data-matriks-tambah-setoran title="Tambah setoran (cicilan) untuk paket ini"
        class="rounded border border-sky-500 px-1.5 py-0.5 text-[11px] font-semibold text-sky-700 hover:bg-sky-50">+&nbsp;Cicilan</button>
</div>
</div>
