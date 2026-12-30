{{-- Satu paket pekerjaan pada sebuah rekomendasi: nama, penyedia, nilai, lalu tindak lanjut, setoran & buktinya. $nama: awalan nama isian, $p: kunci paket, $paket: isian paket. --}}
@php($isianPaket = 'block w-full rounded border border-slate-200 bg-white px-1.5 py-1 text-xs leading-snug focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-400')
@php($berkasPaket = str_replace(['temuan[', '[rekomendasi]', '[paket]'], ['berkas_paket[', '', ''], $nama)."[{$p}]")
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
<div class="grid grid-cols-4 items-start gap-1">
    @foreach (['sesuai' => 'Sesuai (Rp)', 'setor' => 'Setor (Rp)'] as $kolom => $teks)
        <label class="{{ $labelPaket }}">{{ $teks }}
            <input name="{{ $nama }}[{{ $p }}][{{ $kolom }}]" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="paket_{{ $kolom }}"
                class="{{ $isianPaket }} text-right text-slate-800" value="{{ $paket[$kolom] ?? '' }}"
                @if ($kolom === 'setor') title="Bila kosong, dianggap sama dengan Sesuai" @endif>
        </label>
    @endforeach
    <label class="{{ $labelPaket }}">Tgl Setor
        <input name="{{ $nama }}[{{ $p }}][tgl_setor]" type="date" min="2000-01-01" max="2099-12-31" class="{{ $isianPaket }} text-slate-800" value="{{ $paket['tgl_setor'] ?? '' }}">
    </label>
    <div class="{{ $labelPaket }} text-right">Sisa (Rp)
        <span data-matriks-sisa-paket class="block px-1.5 py-1 text-xs font-semibold text-slate-700"></span>
    </div>
</div>
<div class="grid grid-cols-2 items-center gap-1">
    <input type="file" multiple name="{{ $berkasPaket }}[berkas][]" aria-label="Bukti setor paket ini" title="Bukti setor paket ini (boleh beberapa file)"
        accept="{{ collect(\App\Models\LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',') }}"
        data-maks-kb="{{ \App\Models\LhpBpkRiTemuanRekomendasi::batasBerkasKb() }}"
        class="min-w-0 text-[11px] file:mr-1 file:rounded file:border-0 file:bg-sky-100 file:px-1.5 file:py-0.5 file:text-[11px] file:font-semibold file:text-sky-700">
    <input type="text" name="{{ $berkasPaket }}[keterangan]" maxlength="1000" aria-label="Keterangan bukti" placeholder="Keterangan bukti, mis. STS 18 Mei 2026" class="{{ $isianPaket }}">
</div>
</div>
